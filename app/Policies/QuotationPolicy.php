<?php

namespace App\Policies;

use App\Models\Quotation;
use App\Models\User;
use App\Services\WorkspaceContext;
use App\Services\WorkspacePermission;

class QuotationPolicy
{
    public function __construct(
        protected WorkspacePermission $permissions,
        protected WorkspaceContext $context,
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->permissions->can($user, 'quotation.view');
    }

    public function view(User $user, Quotation $quotation): bool
    {
        return $this->belongsToContext($quotation)
            && $this->permissions->can($user, 'quotation.view');
    }

    public function manage(User $user, Quotation $quotation): bool
    {
        return $this->belongsToContext($quotation)
            && $this->permissions->can($user, 'quotation.manage');
    }

    public function send(User $user, Quotation $quotation): bool
    {
        return $this->belongsToContext($quotation)
            && $this->permissions->can($user, 'quotation.send');
    }

    protected function belongsToContext(Quotation $quotation): bool
    {
        return $this->context->workspace()?->id === $quotation->workspace_id;
    }
}
