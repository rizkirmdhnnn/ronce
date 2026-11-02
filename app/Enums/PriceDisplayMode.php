<?php

namespace App\Enums;

enum PriceDisplayMode: string
{
    case Fixed = 'FIXED';
    case StartingFrom = 'STARTING_FROM';
    case QuoteRequired = 'QUOTE_REQUIRED';
    case NoPublicPrice = 'NO_PUBLIC_PRICE';

    public function label(): string
    {
        return match ($this) {
            self::Fixed => 'Harga tetap',
            self::StartingFrom => 'Mulai dari',
            self::QuoteRequired => 'Perlu penawaran',
            self::NoPublicPrice => 'Harga tidak ditampilkan',
        };
    }
}
