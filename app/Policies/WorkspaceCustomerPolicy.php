<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WorkspaceCustomer;
use App\Services\WorkspaceContext;
use App\Services\WorkspacePermission;

class WorkspaceCustomerPolicy
{
    public function __construct(
        protected WorkspacePermission $permissions,
        protected WorkspaceContext $context,
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->permissions->can($user, 'customer.view');
    }

    public function view(User $user, WorkspaceCustomer $customer): bool
    {
        return $this->belongsToContext($customer)
            && $this->permissions->can($user, 'customer.view');
    }

    public function update(User $user, WorkspaceCustomer $customer): bool
    {
        return $this->belongsToContext($customer)
            && $this->permissions->can($user, 'customer.manage');
    }

    public function note(User $user, WorkspaceCustomer $customer): bool
    {
        return $this->belongsToContext($customer)
            && $this->permissions->can($user, 'customer.note');
    }

    protected function belongsToContext(WorkspaceCustomer $customer): bool
    {
        return $this->context->workspace()?->id === $customer->workspace_id;
    }
}
