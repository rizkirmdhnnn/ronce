<?php

namespace App\Enums;

enum WorkspaceStatus: string
{
    case Active = 'ACTIVE';
    case Suspended = 'SUSPENDED';
    case Closed = 'CLOSED';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Suspended => 'Ditangguhkan',
            self::Closed => 'Ditutup',
        };
    }
}
