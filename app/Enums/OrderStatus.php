<?php

namespace App\Enums;

enum OrderStatus: string
{
    case DRAFT = 'DRAFT';
    case PENDING_CONFIRMATION = 'PENDING_CONFIRMATION';
    case QUEUED = 'QUEUED';
    case PRINTING = 'PRINTING';
    case READY = 'READY';
    case COMPLETED = 'COMPLETED';
    case CANCELLED = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draf (Pilih Opsi)',
            self::PENDING_CONFIRMATION => 'Menunggu Konfirmasi',
            self::QUEUED => 'Antre Print',
            self::PRINTING => 'Sedang Diprint',
            self::READY => 'Siap Diambil',
            self::COMPLETED => 'Selesai',
            self::CANCELLED => 'Dibatalkan',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::DRAFT => 'slate',
            self::PENDING_CONFIRMATION => 'amber',
            self::QUEUED => 'sky',
            self::PRINTING => 'indigo',
            self::READY => 'emerald',
            self::COMPLETED => 'teal',
            self::CANCELLED => 'rose',
        };
    }
}
