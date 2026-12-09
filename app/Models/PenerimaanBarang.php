<?php

namespace App\Models;

use App\Enums\StatusPenerimaan;
use App\Enums\TipePembayaranPemasok;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PenerimaanBarang extends Model
{
    use HasFactory;

    protected $table = 'penerimaan_barang';

    protected $fillable = [
        'nomor',
        'pesanan_id',
        'pemasok_id',
        'faktur',
        'tanggal',
        'status',
        'disetujui_oleh',
        'waktu_approve',
        'catatan',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'status' => StatusPenerimaan::class,
        'waktu_approve' => 'datetime',
    ];

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(PesananPembelian::class, 'pesanan_id');
    }

    public function pemasok(): BelongsTo
    {
        return $this->belongsTo(Pemasok::class, 'pemasok_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DetailPenerimaan::class, 'penerimaan_id');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(PembayaranPemasok::class, 'penerimaan_id');
    }

    public function returPemasok(): HasMany
    {
        return $this->hasMany(ReturPemasok::class, 'penerimaan_id');
    }

    public function verifikasi(string $disetujuiOleh): void
    {
        $this->status = StatusPenerimaan::DISETUJUI;
        $this->disetujui_oleh = $disetujuiOleh;
        $this->waktu_approve = now();
        $this->save();
    }

    public function tolak(string $ditolakOleh, ?string $catatan = null): void
    {
        $this->status = StatusPenerimaan::DITOLAK;
        $this->disetujui_oleh = $ditolakOleh;
        $this->waktu_approve = now();

        if (filled($catatan)) {
            $this->catatan = $catatan;
        }

        $this->save();
    }

    public function totalNilai(): int
    {
        $details = $this->relationLoaded('details') ? $this->details : $this->details()->get();

        return (int) $details->sum(fn ($detail) => $detail->qty_faktur * $detail->harga_beli);
    }

    public function totalDibayar(): int
    {
        $pembayaran = $this->relationLoaded('pembayaran') ? $this->pembayaran : $this->pembayaran()->get();

        return (int) $pembayaran->where('status', '!=', 'BATAL')->sum('jumlah');
    }

    public function sisaPembayaran(): int
    {
        return max(0, $this->totalNilai() - $this->totalDibayar());
    }

    public function sisaHutang(): int
    {
        $pembayaran = $this->relationLoaded('pembayaran') ? $this->pembayaran : $this->pembayaran()->get();

        return (int) $pembayaran
            ->where('tipe', TipePembayaranPemasok::HUTANG)
            ->where('status', 'MENUNGGU')
            ->sum('jumlah');
    }
}