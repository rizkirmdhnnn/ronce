<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case BankTransfer = 'BANK_TRANSFER';
    case Cash = 'CASH';
    case Qris = 'QRIS';
    case EWallet = 'EWALLET';
    case Other = 'OTHER';

    public function label(): string
    {
        return match ($this) {
            self::BankTransfer => 'Transfer bank',
            self::Cash => 'Tunai',
            self::Qris => 'QRIS',
            self::EWallet => 'Dompet digital',
            self::Other => 'Lainnya',
        };
    }
}
