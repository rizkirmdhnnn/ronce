<?php

namespace App\Services;

use App\Enums\InvoiceDocumentStatus;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        protected SequenceService $sequences,
        protected ActivityLogger $activity,
        protected OutboxService $outbox,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function record(Invoice $invoice, array $data, User $actor): Payment
    {
        if ($invoice->document_status !== InvoiceDocumentStatus::Issued) {
            throw ValidationException::withMessages([
                'invoice' => 'Pembayaran hanya dapat dicatat untuk invoice yang sudah diterbitkan.',
            ]);
        }

        return DB::transaction(function () use ($invoice, $data, $actor) {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $amount = (int) $data['amount_minor'];

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount_minor' => 'Jumlah pembayaran harus lebih dari nol.',
                ]);
            }

            if (($data['currency'] ?? $invoice->currency) !== $invoice->currency) {
                throw ValidationException::withMessages([
                    'currency' => 'Mata uang pembayaran harus sama dengan mata uang invoice.',
                ]);
            }

            if ($amount > $invoice->outstandingTotalMinor()) {
                throw ValidationException::withMessages([
                    'amount_minor' => 'Jumlah pembayaran melebihi sisa tagihan invoice.',
                ]);
            }

            if (! empty($data['payment_schedule_id'])) {
                $scheduleExists = $invoice->schedules()
                    ->whereKey($data['payment_schedule_id'])
                    ->exists();

                if (! $scheduleExists) {
                    throw ValidationException::withMessages([
                        'payment_schedule_id' => 'Jadwal pembayaran tidak terkait dengan invoice ini.',
                    ]);
                }
            }

            $payment = Payment::query()->create([
                'workspace_id' => $invoice->workspace_id,
                'invoice_id' => $invoice->id,
                'reference' => $this->sequences->next('payment', $invoice->workspace_id, 'PAY'),
                'amount_minor' => $amount,
                'currency' => $invoice->currency,
                'method' => $data['method'],
                'status' => PaymentStatus::PendingVerification,
                'received_at' => $data['received_at'],
                'provider_reference' => $data['provider_reference'] ?? null,
                'proof_url' => $data['proof_url'] ?? null,
                'notes' => $data['notes'] ?? null,
                'recorded_by' => $actor->id,
            ]);

            $payment->allocations()->create([
                'invoice_id' => $invoice->id,
                'payment_schedule_id' => $data['payment_schedule_id'] ?? null,
                'amount_minor' => $amount,
            ]);

            $this->activity->log($invoice->workspace, 'payment.recorded', $payment, [
                'reference' => $payment->reference,
                'invoice_number' => $invoice->number,
                'amount_minor' => $amount,
            ], $actor);

            $this->outbox->queue($invoice->workspace, 'payment.recorded', $invoice->customer?->email, [
                'payment_reference' => $payment->reference,
                'invoice_number' => $invoice->number,
                'amount_minor' => $amount,
            ]);

            return $payment->fresh(['invoice', 'allocations']);
        });
    }

    public function verify(Payment $payment, User $actor): Payment
    {
        return DB::transaction(function () use ($payment, $actor) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->status !== PaymentStatus::PendingVerification) {
                throw ValidationException::withMessages([
                    'payment' => 'Hanya pembayaran yang menunggu verifikasi yang dapat dikonfirmasi.',
                ]);
            }

            $payment->update([
                'status' => PaymentStatus::Confirmed,
                'verified_by' => $actor->id,
                'verified_at' => now(),
                'rejection_reason' => null,
            ]);

            $this->activity->log($payment->workspace, 'payment.verified', $payment, [
                'reference' => $payment->reference,
                'amount_minor' => $payment->amount_minor,
            ], $actor);

            $this->outbox->queue($payment->workspace, 'payment.verified', $payment->invoice?->customer?->email, [
                'payment_reference' => $payment->reference,
                'amount_minor' => $payment->amount_minor,
            ]);

            return $payment->fresh();
        });
    }

    public function reject(Payment $payment, string $reason, User $actor): Payment
    {
        return DB::transaction(function () use ($payment, $reason, $actor) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->status !== PaymentStatus::PendingVerification) {
                throw ValidationException::withMessages([
                    'payment' => 'Hanya pembayaran yang menunggu verifikasi yang dapat ditolak.',
                ]);
            }

            $payment->update([
                'status' => PaymentStatus::Rejected,
                'verified_by' => $actor->id,
                'verified_at' => now(),
                'rejection_reason' => $reason,
            ]);

            $this->activity->log($payment->workspace, 'payment.rejected', $payment, [
                'reference' => $payment->reference,
                'amount_minor' => $payment->amount_minor,
                'reason' => $reason,
            ], $actor);

            return $payment->fresh();
        });
    }

    public function refund(Payment $payment, int $amount, string $reason, User $actor): Refund
    {
        return DB::transaction(function () use ($payment, $amount, $reason, $actor) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->status !== PaymentStatus::Confirmed) {
                throw ValidationException::withMessages([
                    'payment' => 'Hanya pembayaran terverifikasi yang dapat dikembalikan.',
                ]);
            }

            $alreadyRefunded = (int) $payment->refunds()->sum('amount_minor');
            $refundable = $payment->amount_minor - $alreadyRefunded;

            if ($amount <= 0 || $amount > $refundable) {
                throw ValidationException::withMessages([
                    'amount_minor' => 'Jumlah refund melebihi nilai pembayaran yang tersedia.',
                ]);
            }

            $refund = Refund::query()->create([
                'workspace_id' => $payment->workspace_id,
                'payment_id' => $payment->id,
                'amount_minor' => $amount,
                'reason' => $reason,
                'created_by' => $actor->id,
            ]);

            $this->activity->log($payment->workspace, 'payment.refunded', $payment, [
                'reference' => $payment->reference,
                'amount_minor' => $amount,
                'reason' => $reason,
            ], $actor);

            return $refund;
        });
    }
}
