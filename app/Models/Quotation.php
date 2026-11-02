<?php

namespace App\Models;

use App\Enums\QuotationStatus;
use Carbon\CarbonImmutable;
use Database\Factories\QuotationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property QuotationStatus $status
 * @property CarbonImmutable|null $valid_until
 * @property CarbonImmutable|null $accepted_at
 * @property CarbonImmutable|null $declined_at
 * @property array<string, mixed>|null $accepted_snapshot
 * @property Inquiry $inquiry
 * @property Workspace $workspace
 */
class Quotation extends Model
{
    /** @use HasFactory<QuotationFactory> */
    use HasFactory;

    protected $fillable = [
        'workspace_id', 'inquiry_id', 'version', 'reference', 'status', 'currency',
        'subtotal_minor', 'discount_minor', 'total_minor', 'deposit_percent',
        'valid_until', 'terms', 'notes', 'accepted_snapshot', 'sent_at', 'viewed_at',
        'accepted_at', 'declined_at', 'responder_name', 'response_note', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => QuotationStatus::class,
            'valid_until' => 'date',
            'subtotal_minor' => 'integer',
            'discount_minor' => 'integer',
            'total_minor' => 'integer',
            'accepted_snapshot' => 'array',
            'sent_at' => 'datetime',
            'viewed_at' => 'datetime',
            'accepted_at' => 'datetime',
            'declined_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /** @return BelongsTo<Inquiry, $this> */
    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    /** @return HasMany<QuotationItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class)->orderBy('sort_order');
    }

    /** @return HasOne<Booking, $this> */
    public function booking(): HasOne
    {
        return $this->hasOne(Booking::class);
    }

    public function isExpired(): bool
    {
        return $this->valid_until !== null && $this->valid_until->isPast();
    }

    public function isActionable(): bool
    {
        return $this->status->isOpenForCustomer() && ! $this->isExpired();
    }

    /** @return array<string, mixed> */
    public function acceptedTermsSnapshot(): array
    {
        return $this->accepted_snapshot ?? [];
    }
}
