<?php

namespace App\Enums;

enum MembershipRole: string
{
    case Owner = 'OWNER';
    case Admin = 'ADMIN';
    case Manager = 'MANAGER';
    case Finance = 'FINANCE';
    case Staff = 'STAFF';
    case Freelancer = 'FREELANCER';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Pemilik',
            self::Admin => 'Admin',
            self::Manager => 'Manajer',
            self::Finance => 'Keuangan',
            self::Staff => 'Staf',
            self::Freelancer => 'Freelancer',
        };
    }

    /** @return array<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
