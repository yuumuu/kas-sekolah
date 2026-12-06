<?php

namespace App\Enums;

enum TransactionSource: string
{
    case Manual = 'manual';
    case Ocr = 'ocr';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Manual',
            self::Ocr => 'OCR',
        };
    }
}
