<?php

namespace App\Enums;

enum BookingStatus: string
{
    case PendingReview = 'PENDING_REVIEW';
    case AwaitingCustomer = 'AWAITING_CUSTOMER';
    case PendingPayment = 'PENDING_PAYMENT';
    case Confirmed = 'CONFIRMED';
    case RescheduleRequested = 'RESCHEDULE_REQUESTED';
    case Cancelled = 'CANCELLED';
    case Rejected = 'REJECTED';
    case Completed = 'COMPLETED';

    public function label(): string
    {
        return match ($this) {
            self::PendingReview => 'Menunggu tinjauan',
            self::AwaitingCustomer => 'Menunggu pelanggan',
            self::PendingPayment => 'Menunggu pembayaran',
            self::Confirmed => 'Terkonfirmasi',
            self::RescheduleRequested => 'Permintaan jadwal ulang',
            self::Cancelled => 'Dibatalkan',
            self::Rejected => 'Ditolak',
            self::Completed => 'Selesai',
        };
    }

    /** @return array<int, self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::PendingReview => [self::Confirmed, self::AwaitingCustomer, self::PendingPayment, self::Rejected, self::Cancelled],
            self::AwaitingCustomer => [self::Confirmed, self::PendingPayment, self::Cancelled, self::Rejected],
            self::PendingPayment => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::RescheduleRequested, self::Cancelled, self::Completed],
            self::RescheduleRequested => [self::Confirmed, self::Cancelled],
            self::Cancelled, self::Rejected, self::Completed => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    public function consumesCapacity(): bool
    {
        return $this === self::Confirmed;
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::PendingReview, self::AwaitingCustomer, self::PendingPayment, self::RescheduleRequested], true);
    }
}
