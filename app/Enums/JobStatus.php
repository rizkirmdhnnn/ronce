<?php

namespace App\Enums;

enum JobStatus: string
{
    case NotStarted = 'NOT_STARTED';
    case Preparation = 'PREPARATION';
    case InProgress = 'IN_PROGRESS';
    case InReview = 'IN_REVIEW';
    case Delivered = 'DELIVERED';
    case Completed = 'COMPLETED';
    case OnHold = 'ON_HOLD';
    case Cancelled = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::NotStarted => 'Belum mulai',
            self::Preparation => 'Persiapan',
            self::InProgress => 'Dikerjakan',
            self::InReview => 'Ditinjau',
            self::Delivered => 'Terkirim',
            self::Completed => 'Selesai',
            self::OnHold => 'Ditahan',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /** @return array<int, self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::NotStarted => [self::Preparation, self::InProgress, self::OnHold, self::Cancelled],
            self::Preparation => [self::InProgress, self::OnHold, self::Cancelled],
            self::InProgress => [self::InReview, self::OnHold, self::Cancelled],
            self::InReview => [self::InProgress, self::Delivered, self::Cancelled],
            self::Delivered => [self::Completed],
            self::OnHold => [self::Preparation, self::InProgress, self::Cancelled],
            self::Completed, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }
}
