<?php

namespace App\Models;

use App\Enums\StatusRetur;
use App\Enums\MetodeBayar;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Retur extends Model
{
    use HasFactory;

    protected $table = 'retur';

    protected $fillable = [
        'nomor',
        'transaksi_id',
        'trx_nomor',
        'kasir_id',
        'kasir_nama',
        'shift_id',
        'disetujui_oleh',
        'waktu',
        'waktu_approve',
        'alasan',
        'catatan',
        'total_refund',
        'metode_refund',
        'status',
        'sync_status',
        'idempotency_key',
    ];

    protected $casts = [
        'waktu' => 'datetime',
        'waktu_approve' => 'datetime',
        'total_refund' => 'integer',
        'metode_refund' => MetodeBayar::class,
        'status' => StatusRetur::class,
    ];

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id');
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'kasir_id');
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DetailRetur::class, 'retur_id');
    }

    public function hitungTotalRefund(): void
    {
        $details = $this->relationLoaded('details')
            ? $this->details
            : $this->details()->get();

        $this->total_refund = $details->sum('refund');
        $this->save();
    }

    public function setujui(string $disetujuiOleh): void
    {
        $this->status = StatusRetur::DISETUJUI;
        $this->disetujui_oleh = $disetujuiOleh;
        $this->waktu_approve = now();
        $this->save();
    }

    public function tolak(string $ditolakOleh, ?string $catatan = null): void
    {
        $this->status = StatusRetur::DITOLAK;
        $this->disetujui_oleh = $ditolakOleh;
        $this->catatan = $catatan;
        $this->waktu_approve = now();
        $this->save();
    }

    public static function generateNomor(): string
    {
        return HarianCounter::nextNomor('RET');
    }

    public static function generateIdempotencyKey(): string
    {
        return Str::uuid()->toString();
    }
}