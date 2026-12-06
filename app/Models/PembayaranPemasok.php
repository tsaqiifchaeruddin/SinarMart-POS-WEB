<?php

namespace App\Models;

use App\Enums\TipePembayaranPemasok;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembayaranPemasok extends Model
{
    use HasFactory;

    protected $table = 'pembayaran_pemasok';

    protected $fillable = [
        'penerimaan_id',
        'tipe',
        'jumlah',
        'jatuh_tempo',
        'status',
        'waktu',
    ];

    protected $casts = [
        'tipe' => TipePembayaranPemasok::class,
        'jumlah' => 'integer',
        'jatuh_tempo' => 'date',
        'waktu' => 'datetime',
    ];

    public function penerimaan(): BelongsTo
    {
        return $this->belongsTo(PenerimaanBarang::class, 'penerimaan_id');
    }
}