<?php

namespace Database\Factories;

use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMembership;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkspaceMembership>
 */
class WorkspaceMembershipFactory extends Factory
{
    protected $model = WorkspaceMembership::class;

    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'user_id' => User::factory(),
            'role' => MembershipRole::Staff,
            'status' => MembershipStatus::Active,
            'joined_at' => now(),
        ];
    }

    public function owner(): static
    {
        return $this->state(fn () => ['role' => MembershipRole::Owner]);
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => MembershipRole::Admin]);
    }

    public function manager(): static
    {
        return $this->state(fn () => ['role' => MembershipRole::Manager]);
    }

    public function finance(): static
    {
        return $this->state(fn () => ['role' => MembershipRole::Finance]);
    }

    public function staff(): static
    {
        return $this->state(fn () => ['role' => MembershipRole::Staff]);
    }

    public function freelancer(): static
    {
        return $this->state(fn () => ['role' => MembershipRole::Freelancer]);
    }

    public function forWorkspace(Workspace $workspace): static
    {
        return $this->state(fn () => ['workspace_id' => $workspace->id]);
    }
}
