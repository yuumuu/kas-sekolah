<?php

namespace App\Enums;

enum CashNegativePolicy: string
{
    case Warn = 'warn';
    case Block = 'block';

    public function label(): string
    {
        return match ($this) {
            self::Warn => 'Peringatan & Konfirmasi',
            self::Block => 'Blokir Simpan',
        };
    }
}
