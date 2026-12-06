<?php

namespace App\Enums;

enum StatusPesanan: string
{
    case DRAFT = 'DRAFT';
    case DIKIRIM = 'DIKIRIM';
    case DITERIMA = 'DITERIMA';
    case BATAL = 'BATAL';
}