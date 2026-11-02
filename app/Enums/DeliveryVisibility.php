<?php

namespace App\Enums;

enum DeliveryVisibility: string
{
    case Internal = 'INTERNAL';
    case CustomerShared = 'CUSTOMER_SHARED';

    public function label(): string
    {
        return match ($this) {
            self::Internal => 'Internal',
            self::CustomerShared => 'Dibagikan ke pelanggan',
        };
    }
}
