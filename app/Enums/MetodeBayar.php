<?php

namespace App\Enums;

enum MetodeBayar: string
{
    case TUNAI = 'TUNAI';
    case QRIS = 'QRIS';
    case TRANSFER = 'TRANSFER';

    public function label(): string
    {
        return match ($this) {
            self::TUNAI => 'Tunai',
            self::QRIS => 'QRIS',
            self::TRANSFER => 'Transfer Bank',
        };
    }

    public function nonTunai(): bool
    {
        return $this !== self::TUNAI;
    }
}