<?php

namespace App\Enums;

enum JenisDokumen: string
{
    case TRANSAKSI = 'TRANSAKSI';
    case RETUR = 'RETUR';
    case PENERIMAAN = 'PENERIMAAN';
    case PENYESUAIAN_STOK = 'PENYESUAIAN_STOK';
}