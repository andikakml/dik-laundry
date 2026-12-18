<?php

namespace App\Enums;

enum StatusStepKey: string
{
    case Received = 'received';
    case Process = 'process';
    case ReadyForPickup = 'ready_for_pickup';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Awal (Diterima)',
            self::Process => 'Proses Pengerjaan',
            self::ReadyForPickup => 'Siap Diambil',
            self::Completed => 'Selesai / Diambil',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Received => 'slate',
            self::Process => 'sky',
            self::ReadyForPickup => 'amber',
            self::Completed => 'emerald',
        };
    }
}
