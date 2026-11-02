<?php

namespace App\Services;

use App\Enums\SubscriptionPlan;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\Workspace;
use Illuminate\Validation\ValidationException;

class SubscriptionService
{
    public function subscriptionFor(Workspace $workspace): Subscription
    {
        return $workspace->subscription()->firstOrCreate(
            ['workspace_id' => $workspace->id],
            [
                'plan' => SubscriptionPlan::Trial,
                'status' => SubscriptionStatus::Trial,
                'trial_ends_at' => now()->addDays(14),
            ],
        );
    }

    /**
     * @return array<string, int>
     */
    public function limitsFor(Workspace $workspace): array
    {
        $subscription = $this->subscriptionFor($workspace);

        return $subscription->limits();
    }

    /**
     * @return array{services: int, members: int, service_limit: int, member_limit: int}
     */
    public function usage(Workspace $workspace): array
    {
        $subscription = $this->subscriptionFor($workspace);
        $limits = $subscription->limits();

        $services = $workspace->services()->where('status', '!=', 'ARCHIVED')->count();
        $members = $workspace->memberships()->where('status', 'ACTIVE')->count()
            + $workspace->invitations()->where('status', 'PENDING')->where('expires_at', '>', now())->count();

        return [
            'services' => $services,
            'members' => $members,
            'service_limit' => $limits['services'],
            'member_limit' => $limits['members'],
        ];
    }

    public function assertCanCreateService(Workspace $workspace): void
    {
        $this->assertSubscriptionUsable($workspace);
        $usage = $this->usage($workspace);

        if ($usage['service_limit'] !== -1 && $usage['services'] >= $usage['service_limit']) {
            throw ValidationException::withMessages([
                'service' => 'Batas layanan paket Anda sudah tercapai. Tingkatkan paket untuk menambah layanan.',
            ]);
        }
    }

    public function assertCanInviteMember(Workspace $workspace): void
    {
        $this->assertSubscriptionUsable($workspace);
        $usage = $this->usage($workspace);

        if ($usage['member_limit'] !== -1 && $usage['members'] >= $usage['member_limit']) {
            throw ValidationException::withMessages([
                'email' => 'Batas anggota paket Anda sudah tercapai. Tingkatkan paket untuk mengundang anggota.',
            ]);
        }
    }

    protected function assertSubscriptionUsable(Workspace $workspace): void
    {
        $subscription = $this->subscriptionFor($workspace);

        if (! $subscription->status->isUsable()) {
            throw ValidationException::withMessages([
                'subscription' => 'Langganan workspace ini sedang tidak aktif. Hubungi pemilik workspace.',
            ]);
        }
    }

    public function changePlan(Workspace $workspace, SubscriptionPlan $plan): Subscription
    {
        $subscription = $this->subscriptionFor($workspace);
        $isTrial = $plan === SubscriptionPlan::Trial;

        $subscription->update([
            'plan' => $plan,
            'status' => $isTrial ? SubscriptionStatus::Trial : SubscriptionStatus::Active,
            'trial_ends_at' => $isTrial ? now()->addDays(14) : null,
            'current_period_start' => $isTrial ? null : now(),
            'current_period_end' => $isTrial ? null : now()->addDays(30),
            'cancelled_at' => null,
        ]);

        return $subscription;
    }
}
