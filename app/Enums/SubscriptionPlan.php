<?php

namespace App\Enums;

enum SubscriptionPlan: string
{
    case Trial = 'TRIAL';
    case Starter = 'STARTER';
    case Studio = 'STUDIO';
    case Business = 'BUSINESS';

    public function label(): string
    {
        return match ($this) {
            self::Trial => 'Uji Coba',
            self::Starter => 'Starter',
            self::Studio => 'Studio',
            self::Business => 'Business',
        };
    }
}
