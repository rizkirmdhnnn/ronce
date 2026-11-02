<?php

namespace App\Services;

use App\Enums\DeliveryVisibility;
use App\Enums\InquiryStatus;
use App\Models\Booking;
use App\Models\CustomerAccount;
use App\Models\Inquiry;
use App\Models\Invoice;
use App\Models\Job;
use App\Models\Quotation;
use App\Models\Workspace;

class CustomerViewService
{
    public function __construct(protected InvoiceStatusService $invoiceStatus) {}

    /**
     * Build the customer-safe view of an inquiry and its related records.
     * Internal notes, costs, drafts, staff data and private links are never
     * added to this payload.
     *
     * @return array<string, mixed>
     */
    public function inquiryView(Inquiry $inquiry, ?CustomerAccount $account = null): array
    {
        $inquiry->loadMissing([
            'workspace',
            'customer',
            'quotations.items',
            'booking.job.deliveryLinks',
            'booking.invoices.schedules',
            'booking.invoices.allocations.payment',
        ]);

        $workspace = $inquiry->workspace;
        $quotations = $inquiry->quotations
            ->where('status', '!=', 'DRAFT')
            ->map(fn (Quotation $quotation) => $this->quotationView($quotation))
            ->values();

        $booking = $inquiry->booking;

        return [
            'business' => $this->businessView($workspace),
            'reference' => $inquiry->reference,
            'status' => $inquiry->status->value,
            'status_label' => $inquiry->status->label(),
            'next_step' => $this->nextStep($inquiry),
            'created_at' => $inquiry->created_at?->toIso8601String(),
            'booker' => [
                'name' => $inquiry->booker_name,
                'email' => $inquiry->booker_email,
                'phone' => $inquiry->booker_phone,
            ],
            'recipient' => $inquiry->recipient_name ? [
                'name' => $inquiry->recipient_name,
            ] : null,
            'service' => $this->serviceView($inquiry->service_snapshot ?? []),
            'request' => [
                'date' => $inquiry->requested_date?->toDateString(),
                'end_date' => $inquiry->requested_end_date?->toDateString(),
                'start_time' => $inquiry->requested_start_time,
                'end_time' => $inquiry->requested_end_time,
                'timezone' => $inquiry->timezone,
                'location' => $inquiry->location,
                'budget_minor' => $inquiry->budget_minor,
                'target_deadline' => $inquiry->target_deadline?->toDateString(),
                'answers' => $inquiry->answers ?? [],
            ],
            'quotations' => $quotations,
            'booking' => $booking ? $this->bookingView($booking) : null,
            'claim' => [
                'can_claim' => $account !== null
                    && $account->hasVerifiedEmail()
                    && $inquiry->customer?->customer_account_id === null,
                'is_linked' => $account !== null
                    && $inquiry->customer?->customer_account_id === $account->id,
                'requires_account' => $account === null,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function bookingView(Booking $booking): array
    {
        $booking->loadMissing(['job.deliveryLinks', 'invoices.schedules', 'invoices.allocations.payment']);

        $job = $booking->job;

        return [
            'reference' => $booking->reference,
            'status' => $booking->status->value,
            'status_label' => $booking->status->label(),
            'date' => $booking->local_date?->toDateString(),
            'end_date' => $booking->local_end_date?->toDateString(),
            'start_time' => $booking->local_start_time,
            'end_time' => $booking->local_end_time,
            'timezone' => $booking->timezone,
            'location' => $booking->location,
            'agreed_total_minor' => $booking->agreed_total_minor,
            'currency' => $booking->currency,
            'confirmed_at' => $booking->confirmed_at?->toIso8601String(),
            'cancelled_at' => $booking->cancelled_at?->toIso8601String(),
            'cancel_reason' => $booking->cancel_reason,
            'job' => $job ? $this->jobView($job) : null,
            'invoices' => $booking->invoices
                ->where('document_status', '!=', 'DRAFT')
                ->map(fn (Invoice $invoice) => $this->invoiceView($invoice))
                ->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function jobView(Job $job): array
    {
        return [
            'reference' => $job->reference,
            'title' => $job->title,
            'status' => $job->status->value,
            'status_label' => $job->status->label(),
            'due_date' => $job->due_date?->toDateString(),
            'customer_notes' => $job->customer_notes,
            'delivery_links' => $job->deliveryLinks
                ->where('visibility', DeliveryVisibility::CustomerShared)
                ->map(fn ($link) => ['label' => $link->label, 'url' => $link->url])
                ->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function invoiceView(Invoice $invoice): array
    {
        return [
            'id' => $invoice->id,
            'number' => $invoice->number,
            'currency' => $invoice->currency,
            'total_minor' => $invoice->total_minor,
            'paid_minor' => $this->invoiceStatus->paidMinor($invoice),
            'outstanding_minor' => $invoice->outstandingTotalMinor(),
            'payment_state' => $this->invoiceStatus->stateFor($invoice)->value,
            'payment_state_label' => $this->invoiceStatus->stateFor($invoice)->label(),
            'issue_date' => $invoice->issue_date?->toDateString(),
            'due_date' => $invoice->due_date?->toDateString(),
            'schedules' => $invoice->schedules->map(fn ($schedule) => [
                'label' => $schedule->label,
                'amount_minor' => $schedule->amount_minor,
                'due_date' => $schedule->due_date?->toDateString(),
            ])->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function quotationView(Quotation $quotation): array
    {
        return [
            'id' => $quotation->id,
            'reference' => $quotation->reference,
            'version' => $quotation->version,
            'status' => $quotation->status->value,
            'status_label' => $quotation->status->label(),
            'currency' => $quotation->currency,
            'subtotal_minor' => $quotation->subtotal_minor,
            'discount_minor' => $quotation->discount_minor,
            'total_minor' => $quotation->total_minor,
            'deposit_percent' => $quotation->deposit_percent,
            'valid_until' => $quotation->valid_until?->toDateString(),
            'terms' => $quotation->terms,
            'is_expired' => $quotation->isExpired(),
            'can_respond' => $quotation->isActionable(),
            'accepted_at' => $quotation->accepted_at?->toIso8601String(),
            'declined_at' => $quotation->declined_at?->toIso8601String(),
            'items' => $quotation->items->map(fn ($item) => [
                'description' => $item->description,
                'quantity' => $item->quantity,
                'unit_price_minor' => $item->unit_price_minor,
                'total_minor' => $item->total_minor,
            ])->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function businessView(Workspace $workspace): array
    {
        return [
            'name' => $workspace->name,
            'slug' => $workspace->slug,
            'tagline' => $workspace->tagline,
            'description' => $workspace->description,
            'email' => $workspace->email,
            'phone' => $workspace->phone,
            'website' => $workspace->website,
            'address' => $workspace->address,
            'brand_color' => $workspace->brand_color,
        ];
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array<string, mixed>
     */
    protected function serviceView(array $snapshot): array
    {
        return [
            'name' => $snapshot['name'] ?? null,
            'booking_model' => $snapshot['booking_model'] ?? null,
            'duration_minutes' => $snapshot['duration_minutes'] ?? null,
            'base_price_minor' => $snapshot['base_price_minor'] ?? 0,
            'currency' => $snapshot['currency'] ?? 'IDR',
            'package' => $snapshot['package'] ?? null,
            'addons' => $snapshot['addons'] ?? [],
            'cancellation_policy' => $snapshot['cancellation_policy'] ?? null,
            'booking_terms' => $snapshot['booking_terms'] ?? null,
        ];
    }

    protected function nextStep(Inquiry $inquiry): string
    {
        return match ($inquiry->status) {
            InquiryStatus::New, InquiryStatus::UnderReview, InquiryStatus::NeedsInformation => 'Bisnis sedang meninjau permintaan Anda. Anda akan dihubungi melalui kontak yang diberikan.',
            InquiryStatus::Quoted => 'Penawaran sudah tersedia. Silakan tinjau dan terima atau tolak melalui tautan aman ini.',
            InquiryStatus::Accepted, InquiryStatus::Converted => 'Permintaan Anda telah diterima. Pantau status booking di halaman ini.',
            InquiryStatus::Rejected => 'Permintaan ini tidak dapat dilanjutkan. Hubungi bisnis untuk informasi lebih lanjut.',
            InquiryStatus::Expired => 'Penawaran sudah kedaluwarsa. Hubungi bisnis untuk penawaran terbaru.',
            InquiryStatus::Cancelled => 'Permintaan ini telah dibatalkan.',
        };
    }
}
