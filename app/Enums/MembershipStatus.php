<?php

namespace App\Enums;

enum MembershipStatus: string
{
    case Invited = 'INVITED';
    case Active = 'ACTIVE';
    case Suspended = 'SUSPENDED';
    case Removed = 'REMOVED';

    public function label(): string
    {
        return match ($this) {
            self::Invited => 'Diundang',
            self::Active => 'Aktif',
            self::Suspended => 'Ditangguhkan',
            self::Removed => 'Dihapus',
        };
    }
}
