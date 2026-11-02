<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case PendingVerification = 'PENDING_VERIFICATION';
    case Confirmed = 'CONFIRMED';
    case Rejected = 'REJECTED';
    case Reversed = 'REVERSED';

    public function label(): string
    {
        return match ($this) {
            self::PendingVerification => 'Menunggu verifikasi',
            self::Confirmed => 'Terverifikasi',
            self::Rejected => 'Ditolak',
            self::Reversed => 'Dibatalkan',
        };
    }

    public function countsAsPaid(): bool
    {
        return $this === self::Confirmed;
    }
}
