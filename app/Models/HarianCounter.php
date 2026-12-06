<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class HarianCounter extends Model
{
    use HasFactory;

    protected $table = 'harian_counter';

    protected $primaryKey = 'tanggal';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'tanggal',
        'last_seq',
    ];

    protected $casts = [
        'last_seq' => 'integer',
    ];

    /**
     * Ambil nomor dokumen berikutnya secara atomik.
     * Baris counter dikunci (SELECT ... FOR UPDATE) sehingga dua request
     * yang bersamaan tidak akan menghasilkan nomor yang sama.
     */
    public static function nextNomor(string $prefix): string
    {
        $tanggal = now()->format('Ymd');
        $kunci = $prefix . ':' . $tanggal;

        DB::table('harian_counter')->insertOrIgnore([
            'tanggal' => $kunci,
            'last_seq' => 0,
        ]);

        $counter = DB::table('harian_counter')
            ->where('tanggal', $kunci)
            ->lockForUpdate()
            ->first();

        $seq = ((int) ($counter->last_seq ?? 0)) + 1;

        DB::table('harian_counter')
            ->where('tanggal', $kunci)
            ->update(['last_seq' => $seq]);

        return $prefix . '-' . $tanggal . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public static function nextSequence(string $date): int
    {
        return (int) self::nextNomor('SEQ');
    }
}
