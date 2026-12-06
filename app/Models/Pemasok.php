<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pemasok extends Model
{
    use HasFactory;

    protected $table = 'pemasok';

    protected $fillable = [
        'kode',
        'nama',
        'kontak',
        'alamat',
        'aktif',
    ];

    protected $casts = [
        'aktif' => 'boolean',
    ];

    public function penerimaan(): HasMany
    {
        return $this->hasMany(PenerimaanBarang::class, 'pemasok_id');
    }

    public function pesanan(): HasMany
    {
        return $this->hasMany(PesananPembelian::class, 'pemasok_id');
    }
}