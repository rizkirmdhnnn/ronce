<?php

namespace App\Models;

use App\Enums\JobStatus;
use Carbon\CarbonImmutable;
use Database\Factories\JobFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property JobStatus $status
 * @property CarbonImmutable|null $due_date
 * @property CarbonImmutable|null $completed_at
 */
class Job extends Model
{
    /** @use HasFactory<JobFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'service_jobs';

    protected $fillable = [
        'workspace_id', 'booking_id', 'quotation_id', 'workspace_customer_id',
        'reference', 'title', 'description', 'status', 'due_date', 'internal_notes',
        'customer_notes', 'completed_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => JobStatus::class,
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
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

    /** @return HasMany<JobAssignment, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(JobAssignment::class);
    }

    /** @return HasMany<JobAssignment, $this> */
    public function activeAssignments(): HasMany
    {
        return $this->hasMany(JobAssignment::class)->whereNull('removed_at');
    }

    /** @return HasMany<JobTask, $this> */
    public function tasks(): HasMany
    {
        return $this->hasMany(JobTask::class)->orderBy('sort_order');
    }

    /** @return HasMany<JobDeliveryLink, $this> */
    public function deliveryLinks(): HasMany
    {
        return $this->hasMany(JobDeliveryLink::class);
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

    public function isAssignedTo(WorkspaceMembership $membership): bool
    {
        return $this->activeAssignments()->where('workspace_membership_id', $membership->id)->exists();
    }
}
