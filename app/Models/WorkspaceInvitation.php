<?php

namespace App\Models;

use App\Enums\MembershipRole;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property MembershipRole $role
 * @property string $status
 * @property CarbonImmutable $expires_at
 * @property Workspace $workspace
 */
class WorkspaceInvitation extends Model
{
    protected $fillable = [
        'workspace_id', 'email', 'role', 'token_hash', 'invited_by', 'status',
        'expires_at', 'accepted_at', 'accepted_by',
    ];

    protected function casts(): array
    {
        return [
            'role' => MembershipRole::class,
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /** @return BelongsTo<User, $this> */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function isPending(): bool
    {
        return $this->status === 'PENDING' && $this->expires_at->isFuture();
    }
}
