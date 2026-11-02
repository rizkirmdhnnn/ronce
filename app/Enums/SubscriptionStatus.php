<?php

namespace App\Enums;

enum SubscriptionStatus: string
{
    case Trial = 'TRIAL';
    case Active = 'ACTIVE';
    case PastDue = 'PAST_DUE';
    case Grace = 'GRACE';
    case Cancelled = 'CANCELLED';
    case Suspended = 'SUSPENDED';

    public function label(): string
    {
        return match ($this) {
            self::Trial => 'Uji coba',
            self::Active => 'Aktif',
            self::PastDue => 'Lewat jatuh tempo',
            self::Grace => 'Masa tenggang',
            self::Cancelled => 'Dibatalkan',
            self::Suspended => 'Ditangguhkan',
        };
    }

    public function isUsable(): bool
    {
        return in_array($this, [self::Trial, self::Active, self::PastDue, self::Grace], true);
    }
}
