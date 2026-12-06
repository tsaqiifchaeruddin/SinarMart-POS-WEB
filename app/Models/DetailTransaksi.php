<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailTransaksi extends Model
{
    use HasFactory;

    protected $table = 'detail_transaksi';

    protected $fillable = [
        'transaksi_id',
        'barang_id',
        'kode_barang',
        'nama_barang',
        'qty',
        'harga_jual',
        'harga_beli',
        'subtotal',
    ];

    protected $casts = [
        'qty' => 'integer',
        'harga_jual' => 'integer',
        'harga_beli' => 'integer',
        'subtotal' => 'integer',
    ];

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function calculateSubtotal(): void
    {
        $this->subtotal = $this->qty * $this->harga_jual;
    }
}