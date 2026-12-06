<?php

namespace App\Services;

use App\Models\Pengaturan;
use App\Models\AuditLog;
use App\Models\Pengguna;
use App\Enums\Peran;
use App\Exceptions\ValidationException;

class PengaturanService
{
    public function semua(): array
    {
        return Pengaturan::pluck('nilai', 'kunci')->toArray();
    }

    public function get(string $kunci, string $fallback = ''): string
    {
        return Pengaturan::getValue($kunci, $fallback);
    }

    public function simpan(Pengguna $pengguna, array $values): void
    {
        if (!$pengguna->isPemilik()) {
            throw new ValidationException('Hanya Pemilik yang dapat mengubah pengaturan.');
        }

        if (isset($values['pajak.persen'])) {
            $p = $this->parsePajak($values['pajak.persen']);
            $values['pajak.persen'] = (string) $p;
        }

        foreach ($values as $kunci => $nilai) {
            Pengaturan::setValue($kunci, $nilai ?? '');
        }

        AuditLog::create([
            'aktor' => $pengguna->nama,
            'aksi' => 'UBAH_PENGATURAN',
            'detail' => implode(', ', array_keys($values)),
            'waktu' => now(),
        ]);
    }

    public function simpanPajak(Pengguna $pengguna, float $persen): void
    {
        if (!$pengguna->isPemilik()) {
            throw new ValidationException('Hanya Pemilik yang dapat mengubah pajak.');
        }

        $value = $this->parsePajak((string) $persen);
        Pengaturan::setValue('pajak.persen', (string) $value);

        AuditLog::create([
            'aktor' => $pengguna->nama,
            'aksi' => 'UBAH_PAJAK',
            'detail' => $value . '%',
            'waktu' => now(),
        ]);
    }

    public function getPajakPersen(): float
    {
        return Pengaturan::getPajakPersen();
    }

    public function getNamaToko(): string
    {
        return Pengaturan::getNamaToko();
    }

    public function getFooter(): string
    {
        return Pengaturan::getFooter();
    }

    private function parsePajak(string $value): float
    {
        try {
            $p = (float) str_replace(',', '.', trim($value));
            if ($p < 0 || $p > 100) {
                throw new ValidationException('Pajak harus di antara 0% dan 100%.');
            }
            return $p;
        } catch (\ValueError $e) {
            throw new ValidationException('Nilai pajak tidak valid.');
        }
    }
}