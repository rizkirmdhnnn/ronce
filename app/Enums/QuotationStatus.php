<?php

namespace App\Enums;

enum QuotationStatus: string
{
    case Draft = 'DRAFT';
    case Sent = 'SENT';
    case Viewed = 'VIEWED';
    case Accepted = 'ACCEPTED';
    case Declined = 'DECLINED';
    case Expired = 'EXPIRED';
    case Superseded = 'SUPERSEDED';
    case Cancelled = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Sent => 'Terkirim',
            self::Viewed => 'Dilihat',
            self::Accepted => 'Diterima',
            self::Declined => 'Ditolak',
            self::Expired => 'Kedaluwarsa',
            self::Superseded => 'Digantikan',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function isOpenForCustomer(): bool
    {
        return $this === self::Sent || $this === self::Viewed;
    }

    public function isImmutable(): bool
    {
        return in_array($this, [self::Accepted, self::Superseded, self::Declined, self::Expired], true);
    }
}
