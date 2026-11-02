<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\CustomerAccount;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function log(
        Workspace $workspace,
        string $action,
        ?Model $subject = null,
        array $metadata = [],
        ?User $actor = null,
    ): ActivityLog {
        $actor ??= Auth::guard('web')->user();
        $customer = Auth::guard('customer')->user();

        $actorType = null;
        $actorId = null;
        $actorName = null;

        if ($actor instanceof User) {
            $actorType = User::class;
            $actorId = $actor->id;
            $actorName = $actor->name;
        } elseif ($customer instanceof CustomerAccount) {
            $actorType = CustomerAccount::class;
            $actorId = $customer->id;
            $actorName = $customer->name;
        }

        return ActivityLog::query()->create([
            'workspace_id' => $workspace->id,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'actor_name' => $actorName,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'metadata' => $metadata,
        ]);
    }
}
