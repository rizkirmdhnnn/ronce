<?php

namespace App\Enums;

enum BookingModel: string
{
    case Appointment = 'APPOINTMENT';
    case EventDate = 'EVENT_DATE';
    case ProjectQuote = 'PROJECT_QUOTE';

    public function label(): string
    {
        return match ($this) {
            self::Appointment => 'Janji temu',
            self::EventDate => 'Tanggal acara',
            self::ProjectQuote => 'Proyek / penawaran',
        };
    }

    /** @return array<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
