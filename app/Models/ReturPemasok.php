<?php

namespace App\Models;

use App\Enums\StatusReturPemasok;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturPemasok extends Model
{
    use HasFactory;

    protected $table = 'retur_pemasok';

    protected $fillable = [
        'nomor',
        'penerimaan_id',
        'detail_penerimaan_id',
        'pemasok_id',
        'barang_id',
        'kode_barang',
        'nama_barang',
        'qty',
        'qty_diterima',
        'harga_beli',
        'status',
        'catatan',
        'diterima_oleh',
        'waktu_terima',
    ];

    protected $casts = [
        'qty' => 'integer',
        'qty_diterima' => 'integer',
        'harga_beli' => 'integer',
        'status' => StatusReturPemasok::class,
        'waktu_terima' => 'datetime',
    ];

    public function penerimaan(): BelongsTo
    {
        return $this->belongsTo(PenerimaanBarang::class, 'penerimaan_id');
    }

    public function detailPenerimaan(): BelongsTo
    {
        return $this->belongsTo(DetailPenerimaan::class, 'detail_penerimaan_id');
    }

    public function pemasok(): BelongsTo
    {
        return $this->belongsTo(Pemasok::class, 'pemasok_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function sisa(): int
    {
        return max(0, $this->qty - $this->qty_diterima);
    }

    public static function generateNomor(): string
    {
        return HarianCounter::nextNomor('RTP');
    }
}
