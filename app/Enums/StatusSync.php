<?php

namespace App\Enums;

enum StatusSync: string
{
    case MENUNGGU = 'MENUNGGU';
    case TERKIRIM = 'TERKIRIM';
    case GAGAL = 'GAGAL';
}