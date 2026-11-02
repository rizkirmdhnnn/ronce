<?php

namespace App\Services;

use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Enums\SubscriptionPlan;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMembership;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WorkspaceProvisioner
{
    public function __construct(
        protected ActivityLogger $activity,
        protected SubscriptionService $subscriptions,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(User $owner, array $attributes): Workspace
    {
        return DB::transaction(function () use ($owner, $attributes) {
            $workspace = Workspace::query()->create([
                'name' => $attributes['name'],
                'slug' => $this->uniqueSlug($attributes['name']),
                'description' => $attributes['description'] ?? null,
                'tagline' => $attributes['tagline'] ?? null,
                'email' => $attributes['email'] ?? $owner->email,
                'phone' => $attributes['phone'] ?? null,
                'address' => $attributes['address'] ?? null,
                'timezone' => $attributes['timezone'] ?? config('workspace.default_timezone'),
                'currency' => $attributes['currency'] ?? config('workspace.default_currency'),
                'locale' => $attributes['locale'] ?? config('workspace.default_locale'),
                'brand_color' => $attributes['brand_color'] ?? '#107B72',
            ]);

            WorkspaceMembership::query()->create([
                'workspace_id' => $workspace->id,
                'user_id' => $owner->id,
                'role' => MembershipRole::Owner,
                'status' => MembershipStatus::Active,
                'joined_at' => now(),
            ]);

            Subscription::query()->create([
                'workspace_id' => $workspace->id,
                'plan' => SubscriptionPlan::Trial,
                'status' => SubscriptionStatus::Trial,
                'trial_ends_at' => now()->addDays(14),
            ]);

            $this->activity->log($workspace, 'workspace.created', $workspace, [
                'name' => $workspace->name,
            ], $owner);

            return $workspace;
        });
    }

    public function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);

        if ($base === '') {
            $base = 'workspace';
        }

        $slug = $base;
        $counter = 1;

        while (
            Workspace::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base.'-'.(++$counter);
        }

        return $slug;
    }
}
