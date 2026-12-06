<?php

namespace App\Enums;

enum StatusRetur: string
{
    case MENUNGGU = 'MENUNGGU';
    case DISETUJUI = 'DISETUJUI';
    case DITOLAK = 'DITOLAK';
}