<?php

namespace App\Models;

use App\Enums\BookingModel;
use App\Enums\InquiryStatus;
use Carbon\CarbonImmutable;
use Database\Factories\InquiryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property InquiryStatus $status
 * @property BookingModel $booking_model
 * @property array<string, mixed>|null $service_snapshot
 * @property array<string, mixed>|null $answers
 * @property Workspace $workspace
 * @property WorkspaceCustomer|null $customer
 * @property CarbonImmutable|null $requested_date
 * @property CarbonImmutable|null $requested_end_date
 * @property CarbonImmutable|null $target_deadline
 */
class Inquiry extends Model
{
    /** @use HasFactory<InquiryFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'workspace_id', 'workspace_customer_id', 'service_id', 'reference',
        'booking_model', 'status', 'source', 'booker_name', 'booker_email',
        'booker_phone', 'recipient_name', 'recipient_email', 'recipient_phone',
        'service_snapshot', 'answers', 'requested_date', 'requested_end_date',
        'requested_start_time', 'requested_end_time', 'timezone', 'budget_minor',
        'target_deadline', 'location', 'internal_notes', 'assigned_to', 'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'booking_model' => BookingModel::class,
            'status' => InquiryStatus::class,
            'service_snapshot' => 'array',
            'answers' => 'array',
            'requested_date' => 'date',
            'requested_end_date' => 'date',
            'target_deadline' => 'date',
            'budget_minor' => 'integer',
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

    /** @return BelongsTo<Service, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** @return HasMany<Quotation, $this> */
    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class)->orderByDesc('version');
    }

    /** @return HasOne<Quotation, $this> */
    public function latestQuotation(): HasOne
    {
        return $this->hasOne(Quotation::class)->latestOfMany('version');
    }

    /** @return HasOne<Booking, $this> */
    public function booking(): HasOne
    {
        return $this->hasOne(Booking::class);
    }

    /** @return HasMany<SecureAccessToken, $this> */
    public function accessTokens(): HasMany
    {
        return $this->hasMany(SecureAccessToken::class, 'subject_id')
            ->where('subject_type', self::class);
    }

    /** @return HasMany<ActivityLog, $this> */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'subject_id')
            ->where('subject_type', self::class)
            ->latest();
    }

    public function isConverted(): bool
    {
        return $this->status === InquiryStatus::Converted;
    }
}
