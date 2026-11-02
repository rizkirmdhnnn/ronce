<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;
use App\Services\WorkspaceContext;
use App\Services\WorkspacePermission;

class BookingPolicy
{
    public function __construct(
        protected WorkspacePermission $permissions,
        protected WorkspaceContext $context,
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->permissions->can($user, 'booking.view');
    }

    public function view(User $user, Booking $booking): bool
    {
        return $this->belongsToContext($booking)
            && $this->permissions->can($user, 'booking.view');
    }

    public function confirm(User $user, Booking $booking): bool
    {
        return $this->belongsToContext($booking)
            && $this->permissions->can($user, 'booking.confirm');
    }

    public function update(User $user, Booking $booking): bool
    {
        return $this->belongsToContext($booking)
            && $this->permissions->can($user, 'booking.update');
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $this->belongsToContext($booking)
            && $this->permissions->can($user, 'booking.cancel');
    }

    protected function belongsToContext(Booking $booking): bool
    {
        return $this->context->workspace()?->id === $booking->workspace_id;
    }
}
