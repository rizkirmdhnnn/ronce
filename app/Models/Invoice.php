<?php

namespace App\Models;

use App\Enums\InvoiceDocumentStatus;
use App\Enums\InvoicePaymentState;
use App\Services\InvoiceStatusService;
use Carbon\CarbonImmutable;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property InvoiceDocumentStatus $document_status
 * @property CarbonImmutable|null $due_date
 * @property CarbonImmutable|null $issue_date
 * @property string $payment_state
 * @property int $paid_minor
 * @property int $outstanding_minor
 */
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

    protected $appends = ['payment_state', 'paid_minor', 'outstanding_minor'];

    protected $fillable = [
        'workspace_id', 'booking_id', 'job_id', 'quotation_id', 'workspace_customer_id',
        'number', 'document_status', 'currency', 'subtotal_minor', 'discount_minor',
        'total_minor', 'issue_date', 'due_date', 'notes', 'issued_at', 'voided_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'document_status' => InvoiceDocumentStatus::class,
            'subtotal_minor' => 'integer',
            'discount_minor' => 'integer',
            'total_minor' => 'integer',
            'issue_date' => 'date',
            'due_date' => 'date',
            'issued_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /** @return BelongsTo<WorkspaceCustomer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(WorkspaceCustomer::class, 'workspace_customer_id');
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return BelongsTo<Job, $this> */
    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    /** @return BelongsTo<Quotation, $this> */
    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    /** @return HasMany<InvoiceItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('sort_order');
    }

    /** @return HasMany<PaymentSchedule, $this> */
    public function schedules(): HasMany
    {
        return $this->hasMany(PaymentSchedule::class)->orderBy('sort_order')->orderBy('due_date');
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasMany<PaymentAllocation, $this> */
    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function refundsTotalMinor(): int
    {
        return (int) Refund::query()
            ->whereIn('payment_id', $this->payments()->select('id'))
            ->sum('amount_minor');
    }

    public function isIssued(): bool
    {
        return $this->document_status === InvoiceDocumentStatus::Issued;
    }

    public function paidTotalMinor(): int
    {
        $paid = (int) $this->allocations()
            ->join('payments', 'payments.id', '=', 'payment_allocations.payment_id')
            ->where('payments.status', 'CONFIRMED')
            ->sum('payment_allocations.amount_minor');

        $refunded = (int) Refund::query()
            ->whereIn('payment_id', $this->payments()->select('id'))
            ->sum('amount_minor');

        return max(0, $paid - $refunded);
    }

    public function outstandingTotalMinor(): int
    {
        return max(0, $this->total_minor - $this->paidTotalMinor());
    }

    public function derivedPaymentState(): InvoicePaymentState
    {
        return app(InvoiceStatusService::class)->stateFor($this);
    }

    public function getPaymentStateAttribute(): string
    {
        return $this->derivedPaymentState()->value;
    }

    public function getPaidMinorAttribute(): int
    {
        return $this->paidTotalMinor();
    }

    public function getOutstandingMinorAttribute(): int
    {
        return $this->outstandingTotalMinor();
    }
}
