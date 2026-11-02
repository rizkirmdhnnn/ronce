<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;
use App\Services\WorkspaceContext;
use App\Services\WorkspacePermission;

class InvoicePolicy
{
    public function __construct(
        protected WorkspacePermission $permissions,
        protected WorkspaceContext $context,
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->permissions->can($user, 'invoice.view');
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $this->belongsToContext($invoice)
            && $this->permissions->can($user, 'invoice.view');
    }

    public function create(User $user): bool
    {
        return $this->permissions->can($user, 'invoice.manage');
    }

    public function issue(User $user, Invoice $invoice): bool
    {
        return $this->belongsToContext($invoice)
            && $this->permissions->can($user, 'invoice.issue');
    }

    public function void(User $user, Invoice $invoice): bool
    {
        return $this->belongsToContext($invoice)
            && $this->permissions->can($user, 'invoice.issue');
    }

    protected function belongsToContext(Invoice $invoice): bool
    {
        return $this->context->workspace()?->id === $invoice->workspace_id;
    }
}
