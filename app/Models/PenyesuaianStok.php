<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenyesuaianStok extends Model
{
    use HasFactory;

    protected $table = 'penyesuaian_stok';

    protected $fillable = [
        'barang_id',
        'stok_lama',
        'stok_baru',
        'alasan',
        'oleh',
        'waktu',
    ];

    protected $casts = [
        'stok_lama' => 'integer',
        'stok_baru' => 'integer',
        'waktu' => 'datetime',
    ];

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }
}