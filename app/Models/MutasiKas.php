<?php

namespace App\Models;

use App\Enums\TipeMutasiKas;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MutasiKas extends Model
{
    use HasFactory;

    protected $table = 'mutasi_kas';

    protected $fillable = [
        'shift_id',
        'tipe',
        'jumlah',
        'alasan',
        'disetujui_oleh',
        'waktu',
    ];

    protected $casts = [
        'tipe' => TipeMutasiKas::class,
        'jumlah' => 'integer',
        'waktu' => 'datetime',
    ];

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }
}