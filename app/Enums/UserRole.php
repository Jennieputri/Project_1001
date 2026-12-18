<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Editor = 'editor';

    public function label(): string
    {
        return match ($this)
        {
            self::Admin => 'Admin',
            self::Editor => 'Editor',
        };
    }

    public function description(): string
    {
        return match ($this)
        {
            self::Admin => 'Semua menu, termasuk Kelola User',
            self::Editor => 'Room, bank soal, dan hasil belajar',
        };
    }
}
