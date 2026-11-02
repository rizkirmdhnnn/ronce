<?php

namespace App\Services;

use App\Enums\InvoiceDocumentStatus;
use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Job;
use App\Models\Quotation;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceCustomer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceService
{
    public function __construct(
        protected SequenceService $sequences,
        protected ActivityLogger $activity,
        protected OutboxService $outbox,
    ) {}

    /**
     * @param  array<int, array{description: string, quantity: int, unit_price_minor: int}>  $items
     * @param  array<string, mixed>  $data
     */
    public function create(Workspace $workspace, array $items, array $data, User $actor): Invoice
    {
        if ($items === []) {
            throw ValidationException::withMessages([
                'items' => 'Invoice harus memiliki minimal satu baris.',
            ]);
        }

        $customer = WorkspaceCustomer::query()
            ->where('workspace_id', $workspace->id)
            ->whereKey($data['workspace_customer_id'])
            ->firstOrFail();

        $booking = null;
        $job = null;
        $quotation = null;

        if (! empty($data['booking_id'])) {
            $booking = Booking::query()->where('workspace_id', $workspace->id)->whereKey($data['booking_id'])->firstOrFail();
        }

        if (! empty($data['job_id'])) {
            $job = Job::query()->where('workspace_id', $workspace->id)->whereKey($data['job_id'])->firstOrFail();
        }

        if (! empty($data['quotation_id'])) {
            $quotation = Quotation::query()->where('workspace_id', $workspace->id)->whereKey($data['quotation_id'])->firstOrFail();
        }

        if ($booking !== null && $booking->workspace_customer_id !== $customer->id) {
            throw ValidationException::withMessages([
                'booking_id' => 'Booking yang dipilih bukan milik pelanggan invoice ini.',
            ]);
        }

        if ($job !== null && $job->workspace_customer_id !== $customer->id) {
            throw ValidationException::withMessages([
                'job_id' => 'Pekerjaan yang dipilih bukan milik pelanggan invoice ini.',
            ]);
        }

        if ($quotation !== null && $quotation->inquiry->workspace_customer_id !== $customer->id) {
            throw ValidationException::withMessages([
                'quotation_id' => 'Penawaran yang dipilih bukan milik pelanggan invoice ini.',
            ]);
        }

        return DB::transaction(function () use ($workspace, $items, $data, $actor, $customer, $booking, $job, $quotation) {
            $totals = $this->calculateTotals($items, (int) ($data['discount_minor'] ?? 0));

            $invoice = Invoice::query()->create([
                'workspace_id' => $workspace->id,
                'booking_id' => $booking?->id,
                'job_id' => $job?->id,
                'quotation_id' => $quotation?->id,
                'workspace_customer_id' => $customer->id,
                'number' => $this->sequences->next('invoice', $workspace->id, 'INV'),
                'document_status' => InvoiceDocumentStatus::Draft,
                'currency' => $workspace->currency,
                'subtotal_minor' => $totals['subtotal'],
                'discount_minor' => $totals['discount'],
                'total_minor' => $totals['total'],
                'due_date' => $data['due_date'] ?? now()->addDays((int) config('workspace.invoice_due_days', 7))->toDateString(),
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            foreach (array_values($items) as $index => $item) {
                $quantity = max(1, (int) $item['quantity']);
                $unit = max(0, (int) $item['unit_price_minor']);

                $invoice->items()->create([
                    'description' => $item['description'],
                    'quantity' => $quantity,
                    'unit_price_minor' => $unit,
                    'total_minor' => $quantity * $unit,
                    'sort_order' => $index,
                ]);
            }

            if (! empty($data['schedules'])) {
                $this->replaceSchedules($invoice, $data['schedules']);
            }

            $this->activity->log($workspace, 'invoice.created', $invoice, [
                'number' => $invoice->number,
                'total_minor' => $invoice->total_minor,
            ], $actor);

            return $invoice->fresh(['items', 'schedules', 'customer']);
        });
    }

    public function issue(Invoice $invoice, User $actor): Invoice
    {
        if ($invoice->document_status !== InvoiceDocumentStatus::Draft) {
            throw ValidationException::withMessages([
                'invoice' => 'Hanya invoice draf yang dapat diterbitkan.',
            ]);
        }

        return DB::transaction(function () use ($invoice, $actor) {
            if ($invoice->schedules()->count() === 0) {
                $invoice->schedules()->create([
                    'label' => 'Pelunasan',
                    'amount_minor' => $invoice->total_minor,
                    'due_date' => $invoice->due_date ?? now()->addDays(7),
                    'sort_order' => 0,
                ]);
            }

            $scheduled = (int) $invoice->schedules()->sum('amount_minor');

            if ($scheduled !== $invoice->total_minor) {
                throw ValidationException::withMessages([
                    'schedules' => 'Total jadwal pembayaran harus sama dengan total invoice sebelum diterbitkan.',
                ]);
            }

            $invoice->update([
                'document_status' => InvoiceDocumentStatus::Issued,
                'issue_date' => now()->toDateString(),
                'issued_at' => now(),
            ]);

            $this->activity->log($invoice->workspace, 'invoice.issued', $invoice, [
                'number' => $invoice->number,
                'total_minor' => $invoice->total_minor,
            ], $actor);

            $this->outbox->queue($invoice->workspace, 'invoice.issued', $invoice->customer?->email, [
                'invoice_number' => $invoice->number,
                'total_minor' => $invoice->total_minor,
                'currency' => $invoice->currency,
            ]);

            return $invoice->fresh(['items', 'schedules']);
        });
    }

    /**
     * @param  array{label: string, amount_minor: int, due_date: string}  $schedule
     */
    public function addSchedule(Invoice $invoice, array $schedule, User $actor): void
    {
        if ($invoice->document_status !== InvoiceDocumentStatus::Draft) {
            throw ValidationException::withMessages([
                'invoice' => 'Jadwal hanya dapat ditambahkan pada invoice draf.',
            ]);
        }

        $current = (int) $invoice->schedules()->sum('amount_minor');
        $amount = (int) $schedule['amount_minor'];

        if ($current + $amount > $invoice->total_minor) {
            throw ValidationException::withMessages([
                'amount_minor' => 'Total jadwal pembayaran tidak boleh melebihi total invoice.',
            ]);
        }

        $invoice->schedules()->create([
            'label' => $schedule['label'],
            'amount_minor' => $amount,
            'due_date' => $schedule['due_date'],
            'sort_order' => (int) $invoice->schedules()->max('sort_order') + 1,
        ]);

        $this->activity->log($invoice->workspace, 'invoice.schedule_added', $invoice, [
            'label' => $schedule['label'],
            'amount_minor' => $amount,
        ], $actor);
    }

    public function void(Invoice $invoice, User $actor): Invoice
    {
        if ($invoice->document_status === InvoiceDocumentStatus::Void) {
            return $invoice;
        }

        if ($invoice->paidTotalMinor() > 0) {
            throw ValidationException::withMessages([
                'invoice' => 'Invoice yang sudah memiliki pembayaran tidak dapat dibatalkan. Gunakan refund.',
            ]);
        }

        $invoice->update([
            'document_status' => InvoiceDocumentStatus::Void,
            'voided_at' => now(),
        ]);

        $this->activity->log($invoice->workspace, 'invoice.voided', $invoice, [
            'number' => $invoice->number,
        ], $actor);

        return $invoice->fresh();
    }

    /**
     * @param  array<int, array{description: string, quantity: int, unit_price_minor: int}>  $items
     * @return array{subtotal: int, discount: int, total: int}
     */
    protected function calculateTotals(array $items, int $discount): array
    {
        $subtotal = 0;

        foreach ($items as $item) {
            $subtotal += max(1, (int) $item['quantity']) * max(0, (int) $item['unit_price_minor']);
        }

        $discount = max(0, min($discount, $subtotal));

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $subtotal - $discount,
        ];
    }

    /**
     * @param  array<int, array{label: string, amount_minor: int, due_date: string}>  $schedules
     */
    protected function replaceSchedules(Invoice $invoice, array $schedules): void
    {
        $invoice->schedules()->delete();
        $sum = 0;

        foreach (array_values($schedules) as $index => $schedule) {
            $amount = max(0, (int) $schedule['amount_minor']);
            $sum += $amount;

            $invoice->schedules()->create([
                'label' => $schedule['label'],
                'amount_minor' => $amount,
                'due_date' => $schedule['due_date'],
                'sort_order' => $index,
            ]);
        }

        if ($sum > $invoice->total_minor) {
            throw ValidationException::withMessages([
                'schedules' => 'Total jadwal pembayaran tidak boleh melebihi total invoice.',
            ]);
        }
    }
}
