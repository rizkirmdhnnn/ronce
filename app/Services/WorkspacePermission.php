<?php

namespace App\Services;

use App\Enums\MembershipRole;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMembership;

class WorkspacePermission
{
    public function __construct(protected WorkspaceContext $context) {}

    public function can(?User $user, string $capability, ?Workspace $workspace = null): bool
    {
        if ($user === null) {
            return false;
        }

        $workspace ??= $this->context->workspace();

        if ($workspace === null) {
            return false;
        }

        $membership = $workspace->membershipFor($user);

        if ($membership === null || ! $membership->isActive()) {
            return false;
        }

        return $this->membershipCan($membership, $capability);
    }

    public function membershipCan(WorkspaceMembership $membership, string $capability): bool
    {
        if (! $membership->isActive()) {
            return false;
        }

        return in_array($capability, $this->capabilitiesFor($membership), true);
    }

    /**
     * @return array<int, string>
     */
    public function capabilitiesFor(?WorkspaceMembership $membership): array
    {
        if ($membership === null) {
            return [];
        }

        $role = $membership->role->value;
        $capabilities = config("workspace.roles.{$role}", []);

        if (in_array('*', $capabilities, true)) {
            return $this->allCapabilities();
        }

        return $capabilities;
    }

    /**
     * @return array<int, string>
     */
    public function allCapabilities(): array
    {
        // Capabilities that are reserved to the owner are not listed in any
        // non-owner role map, so seed the complete capability set explicitly.
        $capabilities = ['workspace.subscription.manage' => true];

        foreach (config('workspace.roles', []) as $roleCapabilities) {
            foreach ($roleCapabilities as $capability) {
                if ($capability !== '*') {
                    $capabilities[$capability] = true;
                }
            }
        }

        return array_keys($capabilities);
    }

    public function isManagerial(WorkspaceMembership $membership): bool
    {
        return in_array($membership->role, [
            MembershipRole::Owner,
            MembershipRole::Admin,
            MembershipRole::Manager,
        ], true);
    }
}
