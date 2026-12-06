<?php

namespace App\Models;

use App\Enums\JenisDokumen;
use App\Enums\StatusSync;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Outbox extends Model
{
    use HasFactory;

    protected $table = 'outbox';

    protected $fillable = [
        'jenis',
        'ref_id',
        'idempotency_key',
        'payload',
        'status',
        'attempts',
        'last_error',
        'next_attempt',
        'created_at',
        'sent_at',
    ];

    protected $casts = [
        'jenis' => JenisDokumen::class,
        'status' => StatusSync::class,
        'payload' => 'json',
        'attempts' => 'integer',
        'created_at' => 'datetime',
        'sent_at' => 'datetime',
        'next_attempt' => 'datetime',
    ];
}