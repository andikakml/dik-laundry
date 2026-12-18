<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Unpaid = 'unpaid';
    case Partial = 'partial';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Belum Lunas',
            self::Partial => 'Dibayar Sebagian',
            self::Paid => 'Lunas',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Unpaid => 'rose',
            self::Partial => 'amber',
            self::Paid => 'emerald',
        };
    }
}
