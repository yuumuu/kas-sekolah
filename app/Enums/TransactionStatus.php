<?php

namespace App\Enums;

enum TransactionStatus: string
{
    case Posted = 'posted';
    case Void = 'void';

    public function label(): string
    {
        return match ($this) {
            self::Posted => 'Aktif',
            self::Void => 'Batal',
        };
    }
}
