<?php

namespace App\Enums;

enum RoomStatus: string
{
    case Waiting = 'waiting';
    case Started = 'started';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this)
        {
            self::Waiting => 'Menunggu peserta',
            self::Started => 'Sedang berlangsung',
            self::Completed => 'Selesai',
        };
    }
}
