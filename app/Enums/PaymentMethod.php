<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Qris = 'qris';
    case BankTransfer = 'bank_transfer';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Tunai',
            self::Qris => 'QRIS',
            self::BankTransfer => 'Transfer Bank',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Cash => 'emerald',
            self::Qris => 'indigo',
            self::BankTransfer => 'sky',
        };
    }
}
