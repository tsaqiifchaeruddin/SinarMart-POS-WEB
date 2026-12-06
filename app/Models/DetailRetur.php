<?php

namespace App\Models;

use App\Enums\KondisiBarang;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailRetur extends Model
{
    use HasFactory;

    protected $table = 'detail_retur';

    protected $fillable = [
        'retur_id',
        'barang_id',
        'kode_barang',
        'nama_barang',
        'qty',
        'kondisi',
        'harga_jual',
        'harga_beli',
        'refund',
    ];

    protected $casts = [
        'qty' => 'integer',
        'kondisi' => KondisiBarang::class,
        'harga_jual' => 'integer',
        'harga_beli' => 'integer',
        'refund' => 'integer',
    ];

    public function retur(): BelongsTo
    {
        return $this->belongsTo(Retur::class, 'retur_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }
}