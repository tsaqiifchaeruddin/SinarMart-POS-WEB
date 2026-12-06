<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use HasFactory;

    protected $table = 'audit_log';

    protected $fillable = [
        'aktor',
        'aksi',
        'detail',
        'waktu',
    ];

    protected $casts = [
        'waktu' => 'datetime',
    ];
}