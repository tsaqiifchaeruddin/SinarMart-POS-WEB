<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HargaLog extends Model
{
    use HasFactory;

    protected $table = 'harga_log';

    protected $fillable = [
        'barang_id',
        'harga_beli_lama',
        'harga_beli_baru',
        'harga_jual_lama',
        'harga_jual_baru',
        'diubah_oleh',
        'alasan',
        'waktu',
    ];

    protected $casts = [
        'harga_beli_lama' => 'integer',
        'harga_beli_baru' => 'integer',
        'harga_jual_lama' => 'integer',
        'harga_jual_baru' => 'integer',
        'waktu' => 'datetime',
    ];

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }
}