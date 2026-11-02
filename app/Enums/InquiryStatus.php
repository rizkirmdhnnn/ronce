<?php

namespace App\Enums;

enum InquiryStatus: string
{
    case New = 'NEW';
    case UnderReview = 'UNDER_REVIEW';
    case NeedsInformation = 'NEEDS_INFORMATION';
    case Quoted = 'QUOTED';
    case Accepted = 'ACCEPTED';
    case Rejected = 'REJECTED';
    case Expired = 'EXPIRED';
    case Converted = 'CONVERTED';
    case Cancelled = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Baru',
            self::UnderReview => 'Ditinjau',
            self::NeedsInformation => 'Butuh informasi',
            self::Quoted => 'Sudah ditawar',
            self::Accepted => 'Diterima',
            self::Rejected => 'Ditolak',
            self::Expired => 'Kedaluwarsa',
            self::Converted => 'Dikonversi',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /** @return array<int, self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::New => [self::UnderReview, self::Cancelled],
            self::UnderReview => [self::NeedsInformation, self::Quoted, self::Rejected, self::Cancelled],
            self::NeedsInformation => [self::UnderReview, self::Cancelled],
            self::Quoted => [self::Accepted, self::Rejected, self::Expired, self::UnderReview],
            self::Accepted => [self::Converted, self::Cancelled],
            self::Rejected, self::Expired, self::Converted, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    public function isImmutableForQuotation(): bool
    {
        return in_array($this, [self::Rejected, self::Converted, self::Cancelled, self::Expired], true);
    }
}
