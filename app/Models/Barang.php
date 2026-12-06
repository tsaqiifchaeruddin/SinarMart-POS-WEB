<?php

namespace App\Models;

use App\Enums\Peran;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Barang extends Model
{
    use HasFactory;

    protected $table = 'barang';

    protected $fillable = [
        'kode',
        'barcode',
        'nama',
        'kategori_id',
        'satuan',
        'harga_beli',
        'harga_jual',
        'stok',
        'stok_minimum',
        'aktif',
    ];

    protected $casts = [
        'harga_beli' => 'integer',
        'harga_jual' => 'integer',
        'stok' => 'integer',
        'stok_minimum' => 'integer',
        'aktif' => 'boolean',
    ];

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    public function detailTransaksi(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class, 'barang_id');
    }

    public function detailRetur(): HasMany
    {
        return $this->hasMany(DetailRetur::class, 'barang_id');
    }

    public function hargaLog(): HasMany
    {
        return $this->hasMany(HargaLog::class, 'barang_id');
    }

    public function penyesuaianStok(): HasMany
    {
        return $this->hasMany(PenyesuaianStok::class, 'barang_id');
    }

    public function detailPenerimaan(): HasMany
    {
        return $this->hasMany(DetailPenerimaan::class, 'barang_id');
    }

    public function detailPesanan(): HasMany
    {
        return $this->hasMany(DetailPesanan::class, 'barang_id');
    }

    public function isLowStock(): bool
    {
        return $this->stok <= $this->stok_minimum && $this->aktif;
    }

    public function cekStok(int $qty): void
    {
        if ($this->stok < $qty) {
            throw new \App\Exceptions\InsufficientStockException(
                "Stok {$this->nama} tidak mencukupi. Tersedia: {$this->stok}, Dibutuhkan: {$qty}"
            );
        }
    }

    public function kurangiStok(int $qty): void
    {
        $this->decrement('stok', $qty);
    }

    public function tambahStok(int $qty): void
    {
        $this->increment('stok', $qty);
    }
}