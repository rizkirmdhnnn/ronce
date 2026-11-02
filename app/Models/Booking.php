<?php

namespace App\Models;

use App\Enums\BookingModel;
use App\Enums\BookingStatus;
use Carbon\CarbonImmutable;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property BookingStatus $status
 * @property BookingModel $booking_model
 * @property CarbonImmutable|null $local_date
 * @property CarbonImmutable|null $local_end_date
 * @property CarbonImmutable|null $start_at
 * @property CarbonImmutable|null $end_at
 * @property CarbonImmutable|null $confirmed_at
 * @property CarbonImmutable|null $cancelled_at
 * @property array<string, mixed>|null $service_snapshot
 * @property Workspace $workspace
 * @property WorkspaceCustomer|null $customer
 */
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'workspace_id', 'inquiry_id', 'quotation_id', 'workspace_customer_id',
        'service_id', 'reference', 'booking_model', 'status', 'timezone', 'start_at',
        'end_at', 'local_date', 'local_end_date', 'local_start_time', 'local_end_time',
        'service_snapshot', 'agreed_total_minor', 'currency', 'location', 'notes',
        'internal_notes', 'rescheduled_from', 'confirmed_at', 'cancelled_at',
        'cancel_reason', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'booking_model' => BookingModel::class,
            'status' => BookingStatus::class,
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'local_date' => 'date',
            'local_end_date' => 'date',
            'service_snapshot' => 'array',
            'rescheduled_from' => 'array',
            'agreed_total_minor' => 'integer',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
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

    /** @return BelongsTo<Quotation, $this> */
    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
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

    /** @return HasOne<Job, $this> */
    public function job(): HasOne
    {
        return $this->hasOne(Job::class);
    }

    /** @return HasMany<Invoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** @return HasMany<ActivityLog, $this> */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'subject_id')
            ->where('subject_type', self::class)
            ->latest();
    }

    public function isConfirmed(): bool
    {
        return $this->status === BookingStatus::Confirmed;
    }
}
