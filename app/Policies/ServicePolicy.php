<?php

namespace App\Policies;

use App\Models\Service;
use App\Models\User;
use App\Services\WorkspaceContext;
use App\Services\WorkspacePermission;

class ServicePolicy
{
    public function __construct(
        protected WorkspacePermission $permissions,
        protected WorkspaceContext $context,
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->permissions->can($user, 'service.view');
    }

    public function view(User $user, Service $service): bool
    {
        return $this->belongsToContext($service)
            && $this->permissions->can($user, 'service.view');
    }

    public function create(User $user): bool
    {
        return $this->permissions->can($user, 'service.manage');
    }

    public function update(User $user, Service $service): bool
    {
        return $this->belongsToContext($service)
            && $this->permissions->can($user, 'service.manage');
    }

    public function delete(User $user, Service $service): bool
    {
        return $this->belongsToContext($service)
            && $this->permissions->can($user, 'service.manage');
    }

    public function publish(User $user, Service $service): bool
    {
        return $this->belongsToContext($service)
            && $this->permissions->can($user, 'service.publish');
    }

    protected function belongsToContext(Service $service): bool
    {
        return $this->context->workspace()?->id === $service->workspace_id;
    }
}
