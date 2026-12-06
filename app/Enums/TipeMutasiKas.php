<?php

namespace App\Enums;

enum TipeMutasiKas: string
{
    case AMBIL = 'AMBIL';
    case SETOR = 'SETOR';
    case REFUND = 'REFUND';
}