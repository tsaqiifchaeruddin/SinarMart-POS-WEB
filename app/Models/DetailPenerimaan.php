<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DetailPenerimaan extends Model
{
    use HasFactory;

    protected $table = 'detail_penerimaan';

    protected $fillable = [
        'penerimaan_id',
        'barang_id',
        'kode_barang',
        'nama_barang',
        'qty_faktur',
        'qty_baik',
        'qty_rusak',
        'harga_beli',
    ];

    protected $casts = [
        'qty_faktur' => 'integer',
        'qty_baik' => 'integer',
        'qty_rusak' => 'integer',
        'harga_beli' => 'integer',
    ];

    public function penerimaan(): BelongsTo
    {
        return $this->belongsTo(PenerimaanBarang::class, 'penerimaan_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function returPemasok(): HasOne
    {
        return $this->hasOne(ReturPemasok::class, 'detail_penerimaan_id');
    }
}