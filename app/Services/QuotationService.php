<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\InquiryStatus;
use App\Enums\QuotationStatus;
use App\Models\Booking;
use App\Models\Inquiry;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuotationService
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
    public function createVersion(Inquiry $inquiry, array $items, array $data, User $actor): Quotation
    {
        if ($inquiry->status->isImmutableForQuotation()) {
            throw ValidationException::withMessages([
                'inquiry' => 'Permintaan ini sudah tidak dapat dibuatkan penawaran baru.',
            ]);
        }

        return DB::transaction(function () use ($inquiry, $items, $data, $actor) {
            $version = (int) $inquiry->quotations()->max('version') + 1;
            $totals = $this->calculateTotals($items, (int) ($data['discount_minor'] ?? 0));

            $quotation = Quotation::query()->create([
                'workspace_id' => $inquiry->workspace_id,
                'inquiry_id' => $inquiry->id,
                'version' => $version,
                'reference' => $this->sequences->next('quotation', $inquiry->workspace_id, 'QTN'),
                'status' => QuotationStatus::Draft,
                'currency' => $inquiry->service_snapshot['currency'] ?? 'IDR',
                'subtotal_minor' => $totals['subtotal'],
                'discount_minor' => $totals['discount'],
                'total_minor' => $totals['total'],
                'deposit_percent' => (int) ($data['deposit_percent'] ?? 0),
                'valid_until' => $data['valid_until'] ?? now()->addDays((int) config('workspace.quotation_valid_days', 14))->toDateString(),
                'terms' => $data['terms'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            $this->replaceItems($quotation, $items);
            $this->activity->log($inquiry->workspace, 'quotation.created', $quotation, [
                'reference' => $quotation->reference,
                'version' => $version,
                'total_minor' => $quotation->total_minor,
            ], $actor);

            return $quotation->fresh('items');
        });
    }

    /**
     * @param  array<int, array{description: string, quantity: int, unit_price_minor: int}>  $items
     * @param  array<string, mixed>  $data
     */
    public function updateDraft(Quotation $quotation, array $items, array $data, User $actor): Quotation
    {
        if ($quotation->status !== QuotationStatus::Draft) {
            throw ValidationException::withMessages([
                'quotation' => 'Hanya penawaran berstatus draf yang dapat diubah.',
            ]);
        }

        return DB::transaction(function () use ($quotation, $items, $data, $actor) {
            $totals = $this->calculateTotals($items, (int) ($data['discount_minor'] ?? 0));

            $quotation->update([
                'subtotal_minor' => $totals['subtotal'],
                'discount_minor' => $totals['discount'],
                'total_minor' => $totals['total'],
                'deposit_percent' => (int) ($data['deposit_percent'] ?? $quotation->deposit_percent),
                'valid_until' => $data['valid_until'] ?? $quotation->valid_until,
                'terms' => $data['terms'] ?? $quotation->terms,
                'notes' => $data['notes'] ?? $quotation->notes,
            ]);

            $this->replaceItems($quotation, $items);
            $this->activity->log($quotation->workspace, 'quotation.updated', $quotation, [
                'reference' => $quotation->reference,
                'version' => $quotation->version,
            ], $actor);

            return $quotation->fresh('items');
        });
    }

    public function send(Quotation $quotation, User $actor): Quotation
    {
        if ($quotation->status !== QuotationStatus::Draft) {
            throw ValidationException::withMessages([
                'quotation' => 'Hanya penawaran draf yang dapat dikirim.',
            ]);
        }

        return DB::transaction(function () use ($quotation, $actor) {
            $inquiry = $quotation->inquiry;

            if ($inquiry->status->isImmutableForQuotation()) {
                throw ValidationException::withMessages([
                    'quotation' => 'Permintaan ini sudah ditutup dan tidak dapat menerima penawaran baru.',
                ]);
            }

            Quotation::query()
                ->where('inquiry_id', $quotation->inquiry_id)
                ->where('id', '!=', $quotation->id)
                ->whereIn('status', [QuotationStatus::Sent->value, QuotationStatus::Viewed->value])
                ->update(['status' => QuotationStatus::Superseded->value]);

            $quotation->update([
                'status' => QuotationStatus::Sent,
                'sent_at' => now(),
                'valid_until' => $quotation->valid_until ?? now()->addDays(14),
            ]);

            if (in_array($inquiry->status, [InquiryStatus::New, InquiryStatus::UnderReview, InquiryStatus::NeedsInformation], true)) {
                $inquiry->update(['status' => InquiryStatus::Quoted]);
            }

            $this->activity->log($quotation->workspace, 'quotation.sent', $quotation, [
                'reference' => $quotation->reference,
                'total_minor' => $quotation->total_minor,
            ], $actor);

            $this->outbox->queue($quotation->workspace, 'quotation.sent', $inquiry->booker_email, [
                'quotation_reference' => $quotation->reference,
                'inquiry_reference' => $inquiry->reference,
                'total_minor' => $quotation->total_minor,
            ]);

            return $quotation->fresh();
        });
    }

    public function markViewed(Quotation $quotation): void
    {
        if ($quotation->status === QuotationStatus::Sent) {
            $quotation->update(['status' => QuotationStatus::Viewed, 'viewed_at' => now()]);
        }
    }

    public function accept(Quotation $quotation, string $responderName, ?string $note = null): Quotation
    {
        return DB::transaction(function () use ($quotation, $responderName, $note) {
            $quotation = Quotation::query()->lockForUpdate()->findOrFail($quotation->id);

            if (! $quotation->isActionable()) {
                throw ValidationException::withMessages([
                    'quotation' => 'Penawaran ini sudah tidak dapat diterima. Silakan hubungi bisnis untuk penawaran terbaru.',
                ]);
            }

            $snapshot = [
                'version' => $quotation->version,
                'reference' => $quotation->reference,
                'currency' => $quotation->currency,
                'subtotal_minor' => $quotation->subtotal_minor,
                'discount_minor' => $quotation->discount_minor,
                'total_minor' => $quotation->total_minor,
                'deposit_percent' => $quotation->deposit_percent,
                'valid_until' => $quotation->valid_until?->toDateString(),
                'terms' => $quotation->terms,
                'notes' => $quotation->notes,
                'items' => $quotation->items->map(fn ($item) => [
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'unit_price_minor' => $item->unit_price_minor,
                    'total_minor' => $item->total_minor,
                ])->all(),
                'service' => $quotation->inquiry->service_snapshot,
                'accepted_at' => now()->toIso8601String(),
            ];

            $quotation->update([
                'status' => QuotationStatus::Accepted,
                'accepted_at' => now(),
                'responder_name' => $responderName,
                'response_note' => $note,
                'accepted_snapshot' => $snapshot,
            ]);

            $inquiry = $quotation->inquiry;
            $inquiry->update(['status' => InquiryStatus::Accepted]);

            $booking = $inquiry->booking;

            if ($booking === null) {
                $booking = Booking::query()->create([
                    'workspace_id' => $inquiry->workspace_id,
                    'inquiry_id' => $inquiry->id,
                    'quotation_id' => $quotation->id,
                    'workspace_customer_id' => $inquiry->workspace_customer_id,
                    'service_id' => $inquiry->service_id,
                    'reference' => app(SequenceService::class)->next('booking', $inquiry->workspace_id, 'BKG'),
                    'booking_model' => $inquiry->booking_model,
                    'status' => BookingStatus::PendingReview,
                    'timezone' => $inquiry->timezone,
                    'local_date' => $inquiry->requested_date,
                    'local_end_date' => $inquiry->requested_end_date,
                    'local_start_time' => $inquiry->requested_start_time,
                    'local_end_time' => $inquiry->requested_end_time,
                    'service_snapshot' => $inquiry->service_snapshot,
                    'agreed_total_minor' => $quotation->total_minor,
                    'currency' => $quotation->currency,
                    'location' => $inquiry->location,
                ]);
            } else {
                $booking->update([
                    'quotation_id' => $quotation->id,
                    'agreed_total_minor' => $quotation->total_minor,
                ]);
            }

            $inquiry->update(['status' => InquiryStatus::Converted]);

            $this->activity->log($quotation->workspace, 'quotation.accepted', $quotation, [
                'reference' => $quotation->reference,
                'version' => $quotation->version,
                'total_minor' => $quotation->total_minor,
                'responder' => $responderName,
            ]);

            $this->outbox->queue($quotation->workspace, 'quotation.accepted', $quotation->inquiry->booker_email, [
                'quotation_reference' => $quotation->reference,
                'inquiry_reference' => $quotation->inquiry->reference,
                'booking_reference' => $booking->reference,
            ]);

            return $quotation->fresh(['items', 'booking']);
        });
    }

    public function decline(Quotation $quotation, string $responderName, ?string $note = null): Quotation
    {
        return DB::transaction(function () use ($quotation, $responderName, $note) {
            if (! $quotation->isActionable()) {
                throw ValidationException::withMessages([
                    'quotation' => 'Penawaran ini sudah tidak dapat ditolak.',
                ]);
            }

            $quotation->update([
                'status' => QuotationStatus::Declined,
                'declined_at' => now(),
                'responder_name' => $responderName,
                'response_note' => $note,
            ]);

            $quotation->inquiry->update(['status' => InquiryStatus::Rejected]);

            $this->activity->log($quotation->workspace, 'quotation.declined', $quotation, [
                'reference' => $quotation->reference,
                'version' => $quotation->version,
                'responder' => $responderName,
            ]);

            $this->outbox->queue($quotation->workspace, 'quotation.declined', $quotation->inquiry->booker_email, [
                'quotation_reference' => $quotation->reference,
                'inquiry_reference' => $quotation->inquiry->reference,
            ]);

            return $quotation->fresh();
        });
    }

    /**
     * @param  array<int, array{description: string, quantity: int, unit_price_minor: int}>  $items
     * @return array{subtotal: int, discount: int, total: int}
     */
    protected function calculateTotals(array $items, int $discount): array
    {
        $subtotal = 0;

        foreach ($items as $item) {
            $quantity = max(1, (int) $item['quantity']);
            $unit = max(0, (int) $item['unit_price_minor']);
            $subtotal += $quantity * $unit;
        }

        $discount = max(0, min($discount, $subtotal));

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $subtotal - $discount,
        ];
    }

    /**
     * @param  array<int, array{description: string, quantity: int, unit_price_minor: int}>  $items
     */
    protected function replaceItems(Quotation $quotation, array $items): void
    {
        $quotation->items()->delete();

        foreach (array_values($items) as $index => $item) {
            $quantity = max(1, (int) $item['quantity']);
            $unit = max(0, (int) $item['unit_price_minor']);

            $quotation->items()->create([
                'description' => $item['description'],
                'quantity' => $quantity,
                'unit_price_minor' => $unit,
                'total_minor' => $quantity * $unit,
                'sort_order' => $index,
            ]);
        }
    }
}
