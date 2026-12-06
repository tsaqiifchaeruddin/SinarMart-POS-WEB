<?php

namespace App\Models;

use App\Enums\StatusShift;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    use HasFactory;

    protected $table = 'shift';

    protected $fillable = [
        'kasir_id',
        'waktu_buka',
        'waktu_tutup',
        'modal_awal',
        'total_tunai',
        'total_nontunai',
        'total_refund_tunai',
        'total_ambil_kas',
        'total_setor_kas',
        'jumlah_transaksi',
        'uang_fisik',
        'selisih',
        'status',
        'catatan',
    ];

    protected $casts = [
        'waktu_buka' => 'datetime',
        'waktu_tutup' => 'datetime',
        'modal_awal' => 'integer',
        'total_tunai' => 'integer',
        'total_nontunai' => 'integer',
        'total_refund_tunai' => 'integer',
        'total_ambil_kas' => 'integer',
        'total_setor_kas' => 'integer',
        'jumlah_transaksi' => 'integer',
        'uang_fisik' => 'integer',
        'selisih' => 'integer',
        'status' => StatusShift::class,
    ];

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'kasir_id');
    }

    public function transaksis(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'shift_id');
    }

    public function mutasiKas(): HasMany
    {
        return $this->hasMany(MutasiKas::class, 'shift_id');
    }

    public function uangSeharusnya(): int
    {
        return $this->modal_awal
            + $this->total_tunai
            - $this->total_refund_tunai
            + $this->total_setor_kas
            - $this->total_ambil_kas;
    }

    public function hitungSelisih(int $uangFisik): int
    {
        return $uangFisik - $this->uangSeharusnya();
    }

    public function isOpen(): bool
    {
        return $this->status === StatusShift::BUKA;
    }
}