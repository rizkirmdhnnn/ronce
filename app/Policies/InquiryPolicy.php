<?php

namespace App\Policies;

use App\Models\Inquiry;
use App\Models\User;
use App\Services\WorkspaceContext;
use App\Services\WorkspacePermission;

class InquiryPolicy
{
    public function __construct(
        protected WorkspacePermission $permissions,
        protected WorkspaceContext $context,
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->permissions->can($user, 'inquiry.view');
    }

    public function view(User $user, Inquiry $inquiry): bool
    {
        return $this->belongsToContext($inquiry)
            && $this->permissions->can($user, 'inquiry.view');
    }

    public function update(User $user, Inquiry $inquiry): bool
    {
        return $this->belongsToContext($inquiry)
            && $this->permissions->can($user, 'inquiry.update');
    }

    protected function belongsToContext(Inquiry $inquiry): bool
    {
        return $this->context->workspace()?->id === $inquiry->workspace_id;
    }
}
