<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property WorkspaceMembership $membership
 */
class JobAssignment extends Model
{
    protected $fillable = [
        'job_id', 'workspace_membership_id', 'assigned_by', 'assigned_at', 'removed_at',
    ];

    protected function casts(): array
    {
        return ['assigned_at' => 'datetime', 'removed_at' => 'datetime'];
    }

    /** @return BelongsTo<Job, $this> */
    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    /** @return BelongsTo<WorkspaceMembership, $this> */
    public function membership(): BelongsTo
    {
        return $this->belongsTo(WorkspaceMembership::class, 'workspace_membership_id');
    }
}
