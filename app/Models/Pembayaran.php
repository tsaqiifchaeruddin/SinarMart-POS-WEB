<?php

namespace App\Models;

use App\Enums\MetodeBayar;
use App\Enums\StatusBayar;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    use HasFactory;

    protected $table = 'pembayaran';

    protected $fillable = [
        'transaksi_id',
        'metode',
        'nominal',
        'total',
        'uang_diterima',
        'kembalian',
        'referensi',
        'status',
        'waktu',
    ];

    protected $casts = [
        'metode' => MetodeBayar::class,
        'nominal' => 'integer',
        'total' => 'integer',
        'uang_diterima' => 'integer',
        'kembalian' => 'integer',
        'status' => StatusBayar::class,
        'waktu' => 'datetime',
    ];

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id');
    }

    public function validasi(int $total): void
    {
        if ($this->metode === MetodeBayar::TUNAI) {
            if ($this->uang_diterima < $total) {
                throw new \App\Exceptions\InvalidPaymentException(
                    'Uang tunai kurang dari total belanja.'
                );
            }
            $this->kembalian = $this->uang_diterima - $total;
            $this->nominal = $total;
        } else {
            if ($this->nominal !== $total) {
                throw new \App\Exceptions\InvalidPaymentException(
                    'Nominal pembayaran harus sama dengan total.'
                );
            }
            $this->kembalian = 0;
            $this->uang_diterima = $total;
        }
    }
}