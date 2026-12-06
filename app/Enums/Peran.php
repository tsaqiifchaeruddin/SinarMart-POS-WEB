<?php

namespace App\Enums;

enum Peran: string
{
    case PEMILIK = 'pemilik';
    case KASIR = 'kasir';
    case ADMIN_GUDANG = 'admin_gudang';

    public function label(): string
    {
        return match ($this) {
            self::PEMILIK => 'Pemilik',
            self::KASIR => 'Kasir',
            self::ADMIN_GUDANG => 'Admin Gudang',
        };
    }
}