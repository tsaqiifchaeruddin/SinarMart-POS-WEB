<?php

namespace App\Models;

use App\Enums\Peran;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Pengguna extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'pengguna';

    protected $fillable = [
        'username',
        'password',
        'nama',
        'peran',
        'aktif',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password' => 'hashed',
        'peran' => Peran::class,
        'aktif' => 'boolean',
        'last_login_at' => 'datetime',
    ];

    public function shifts()
    {
        return $this->hasMany(Shift::class, 'kasir_id');
    }

    public function transaksis()
    {
        return $this->hasMany(Transaksi::class, 'kasir_id');
    }

    public function returs()
    {
        return $this->hasMany(Retur::class, 'kasir_id');
    }

    public function penerimaanVerifikasi()
    {
        return $this->hasMany(PenerimaanBarang::class, 'disetujui_oleh');
    }

    public function hasRole(Peran|string $role): bool
    {
        if ($role instanceof Peran) {
            return $this->peran === $role;
        }
        return $this->peran->value === $role;
    }

    public function isPemilik(): bool
    {
        return $this->peran === Peran::PEMILIK;
    }

    public function isKasir(): bool
    {
        return $this->peran === Peran::KASIR;
    }

    public function isAdminGudang(): bool
    {
        return $this->peran === Peran::ADMIN_GUDANG;
    }
}