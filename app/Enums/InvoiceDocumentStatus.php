<?php

namespace App\Enums;

enum InvoiceDocumentStatus: string
{
    case Draft = 'DRAFT';
    case Issued = 'ISSUED';
    case Void = 'VOID';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Issued => 'Diterbitkan',
            self::Void => 'Dibatalkan',
        };
    }
}
