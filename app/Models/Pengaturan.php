<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    use HasFactory;

    protected $table = 'pengaturan';

    protected $primaryKey = 'kunci';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'kunci',
        'nilai',
    ];

    public static function getValue(string $kunci, string $default = ''): string
    {
        return self::where('kunci', $kunci)->value('nilai') ?? $default;
    }

    public static function setValue(string $kunci, string $nilai): void
    {
        self::updateOrCreate(['kunci' => $kunci], ['nilai' => $nilai]);
    }

    public static function getPajakPersen(): float
    {
        return (float) self::getValue('pajak.persen', '0');
    }

    public static function getNamaToko(): string
    {
        return self::getValue('toko.nama', 'TOKO SINAR MART');
    }

    public static function getFooter(): string
    {
        return self::getValue('struk.footer', 'Terima kasih, selamat belanja');
    }
}