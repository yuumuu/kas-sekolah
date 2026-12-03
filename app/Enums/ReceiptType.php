<?php

namespace App\Enums;

enum ReceiptType: string
{
    case Struk = 'struk';
    case NotaCetak = 'nota_cetak';
    case TulisTangan = 'tulis_tangan';
    case BuktiTransfer = 'bukti_transfer';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Struk => 'Struk',
            self::NotaCetak => 'Nota Cetak',
            self::TulisTangan => 'Tulis Tangan',
            self::BuktiTransfer => 'Bukti Transfer',
            self::Lainnya => 'Lainnya',
        };
    }

    public function isHandwritten(): bool
    {
        return $this === self::TulisTangan;
    }
}
