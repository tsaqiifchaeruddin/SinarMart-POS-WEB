<?php

namespace App\Models;

use App\Enums\StatusBayar;
use App\Enums\MetodeBayar;
use App\Exceptions\ImmutableTransactionException;
use App\Exceptions\ValidationException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Transaksi extends Model
{
    use HasFactory;

    public const BATAS_DISKON = 100_000;
    public const PERSEN_DISKON = 5.0;

    protected $table = 'transaksi';

    protected $fillable = [
        'nomor',
        'shift_id',
        'kasir_id',
        'waktu',
        'subtotal',
        'diskon_otomatis',
        'diskon_manual',
        'diskon_manual_oleh',
        'diskon_manual_alasan',
        'pajak_persen',
        'pajak_nominal',
        'total',
        'status_bayar',
        'sync_status',
        'duplikat_ditandai',
        'duplikat_alasan',
        'idempotency_key',
    ];

    protected $casts = [
        'waktu' => 'datetime',
        'subtotal' => 'integer',
        'diskon_otomatis' => 'integer',
        'diskon_manual' => 'integer',
        'pajak_persen' => 'decimal:2',
        'pajak_nominal' => 'integer',
        'total' => 'integer',
        'status_bayar' => StatusBayar::class,
        'duplikat_ditandai' => 'boolean',
    ];

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'kasir_id');
    }

    /**
     * Nama kasir tidak disimpan di tabel transaksi (hanya kasir_id),
     * tetapi tetap tersedia untuk struk dan tampilan.
     */
    public function getKasirNamaAttribute(): string
    {
        return $this->kasir?->nama ?? '';
    }

    public function details(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class, 'transaksi_id');
    }

    public function pembayaran(): HasOne
    {
        return $this->hasOne(Pembayaran::class, 'transaksi_id');
    }

    public function returs(): HasMany
    {
        return $this->hasMany(Retur::class, 'transaksi_id');
    }

    public function pastikanBisaDiubah(): void
    {
        if ($this->status_bayar !== StatusBayar::PENDING) {
            throw new ImmutableTransactionException(
                "Transaksi {$this->nomor} sudah diproses dan tidak dapat diubah."
            );
        }
    }

    public function hitungSubtotal(): void
    {
        $details = $this->relationLoaded('details')
            ? $this->details
            : $this->details()->get();

        $this->subtotal = $details->sum(fn ($d) => $d->subtotal);
    }

    public function hitungDiskonOtomatis(): int
    {
        return $this->subtotal > self::BATAS_DISKON
            ? (int) round($this->subtotal * self::PERSEN_DISKON / 100)
            : 0;
    }

    public function hitungTotal(float $pajakPersen, int $diskonManual = 0): void
    {
        $this->hitungSubtotal();
        $this->diskon_otomatis = $this->hitungDiskonOtomatis();

        if ($diskonManual < 0) {
            throw new ValidationException('Diskon manual tidak boleh negatif.');
        }

        $maxDiskon = $this->subtotal - $this->diskon_otomatis;
        if ($diskonManual > $maxDiskon) {
            throw new ValidationException('Diskon manual melebihi nilai belanja.');
        }

        $this->diskon_manual = $diskonManual;
        $this->pajak_persen = max(0, $pajakPersen);

        $dasarPajak = $this->subtotal - $this->diskon_otomatis - $this->diskon_manual;
        $this->pajak_nominal = (int) round($dasarPajak * $this->pajak_persen / 100);
        $this->total = $dasarPajak + $this->pajak_nominal;
    }

    public function lunasi(Pembayaran $pembayaran, float $pajakPersen, int $diskonManual = 0): void
    {
        $this->pastikanBisaDiubah();

        if ($this->details->isEmpty()) {
            throw new ValidationException('Keranjang masih kosong.');
        }

        $this->hitungTotal($pajakPersen, $diskonManual);
        $pembayaran->validasi($this->total);

        $this->pembayaran()->save($pembayaran);
        $this->status_bayar = StatusBayar::LUNAS;
        $this->save();
    }

    public function getTotalQty(): int
    {
        return $this->details->sum('qty');
    }

    public function getTotalModal(): int
    {
        return $this->details->sum(fn ($d) => $d->harga_beli * $d->qty);
    }

    public function isLunas(): bool
    {
        return $this->status_bayar === StatusBayar::LUNAS;
    }

    public static function generateNomor(): string
    {
        return HarianCounter::nextNomor('TRX');
    }

    public static function generateIdempotencyKey(): string
    {
        return Str::uuid()->toString();
    }
}