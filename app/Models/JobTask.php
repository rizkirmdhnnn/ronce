<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property bool $is_done
 * @property CarbonImmutable|null $due_date
 * @property CarbonImmutable|null $completed_at
 */
class JobTask extends Model
{
    protected $fillable = [
        'job_id', 'title', 'notes', 'is_done', 'due_date', 'assigned_membership_id',
        'completed_at', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['is_done' => 'boolean', 'due_date' => 'date', 'completed_at' => 'datetime'];
    }

    /** @return BelongsTo<Job, $this> */
    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    /** @return BelongsTo<WorkspaceMembership, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(WorkspaceMembership::class, 'assigned_membership_id');
    }
}
