<?php

namespace App\Enums;

enum ReservationType: string
{
    case BUILDING = 'building';
    case ROOM = 'room';

    public function label(): string
    {
        return match ($this) {
            self::BUILDING => 'Gedung (Per Hari)',
            self::ROOM => 'Ruang Kelas (Per Jam)',
        };
    }
}