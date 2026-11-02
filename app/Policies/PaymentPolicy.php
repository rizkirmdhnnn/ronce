<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;
use App\Services\WorkspaceContext;
use App\Services\WorkspacePermission;

class PaymentPolicy
{
    public function __construct(
        protected WorkspacePermission $permissions,
        protected WorkspaceContext $context,
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->permissions->can($user, 'payment.record')
            || $this->permissions->can($user, 'payment.verify');
    }

    public function record(User $user): bool
    {
        return $this->permissions->can($user, 'payment.record');
    }

    public function verify(User $user, Payment $payment): bool
    {
        return $this->belongsToContext($payment)
            && $this->permissions->can($user, 'payment.verify');
    }

    public function refund(User $user, Payment $payment): bool
    {
        return $this->belongsToContext($payment)
            && $this->permissions->can($user, 'payment.verify');
    }

    protected function belongsToContext(Payment $payment): bool
    {
        return $this->context->workspace()?->id === $payment->workspace_id;
    }
}
