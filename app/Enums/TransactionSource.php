<?php

namespace App\Enums;

enum TransactionSource: string
{
    case Manual = 'manual';
    case Ocr = 'ocr';
    case Transfer = 'transfer';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Manual',
            self::Ocr => 'OCR',
            self::Transfer => 'Transfer',
        };
    }
}
