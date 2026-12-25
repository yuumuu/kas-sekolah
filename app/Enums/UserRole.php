<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Bendahara = 'bendahara';
    case Pembaca = 'pembaca';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin Sistem',
            self::Bendahara => 'Bendahara',
            self::Pembaca => 'Pembaca',
        };
    }
}
