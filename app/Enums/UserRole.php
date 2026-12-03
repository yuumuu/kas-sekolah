<?php

namespace App\Enums;

enum UserRole: string
{
    case Bendahara = 'bendahara';
    case Pembaca = 'pembaca';

    public function label(): string
    {
        return match ($this) {
            self::Bendahara => 'Bendahara',
            self::Pembaca => 'Pembaca',
        };
    }
}
