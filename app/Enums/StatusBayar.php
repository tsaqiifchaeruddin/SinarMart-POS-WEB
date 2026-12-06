<?php

namespace App\Enums;

enum StatusBayar: string
{
    case PENDING = 'PENDING';
    case LUNAS = 'LUNAS';
    case VOID = 'VOID';
}