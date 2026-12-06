<?php

namespace App\Services;

use App\Enums\MetodeBayar;
use App\Models\Transaksi;
use App\Models\Pengaturan;
use App\Models\AuditLog;
use App\Models\Pengguna;
use App\Models\DetailTransaksi;
use App\Models\Pembayaran;

class StrukService
{
    public const WIDTH = 34;

    public function buatData(Transaksi $transaksi, bool $salinan = false, int $salinanKe = 1): array
    {
        $transaksi->loadMissing('details', 'pembayaran', 'kasir');

        $data = [
            'namaToko' => Pengaturan::getNamaToko(),
            'alamat' => [
                Pengaturan::getValue('toko.alamat1', 'Jl. Melati Raya No. 45'),
                Pengaturan::getValue('toko.alamat2', 'Jurangmangu Timur, Pondok Aren'),
                Pengaturan::getValue('toko.alamat3', 'Tangerang Selatan 15222'),
            ],
            'nomor' => $transaksi->nomor,
            'tanggal' => $transaksi->waktu->format('d/m/Y H:i'),
            'kasir' => $transaksi->kasir_nama,
            'items' => [],
            'subtotal' => $transaksi->subtotal,
            'diskonOtomatis' => $transaksi->diskon_otomatis,
            'diskonManual' => $transaksi->diskon_manual,
            'pajakPersen' => $transaksi->pajak_persen,
            'pajakNominal' => $transaksi->pajak_nominal,
            'total' => $transaksi->total,
            'metode' => $transaksi->pembayaran?->metode?->value ?? '',
            'tunai' => $transaksi->pembayaran?->metode === MetodeBayar::TUNAI ? (int) $transaksi->pembayaran->uang_diterima : 0,
            'kembali' => (int) ($transaksi->pembayaran?->kembalian ?? 0),
            'footer' => Pengaturan::getFooter(),
            'salinan' => $salinan,
            'salinanKe' => $salinanKe,
            'waktuCetak' => now()->format('d/m/Y H:i:s'),
        ];

        foreach ($transaksi->details as $detail) {
            $data['items'][] = [
                'nama' => $detail->nama_barang,
                'qty' => $detail->qty,
                'harga' => $detail->harga_jual,
                'jumlah' => $detail->subtotal,
            ];
        }

        return $data;
    }

    public function render(array $data): string
    {
        $sb = '';

        if ($data['salinan']) {
            $sb .= $this->center("** SALINAN #{$data['salinanKe']} **") . "\n";
            if (!empty($data['waktuCetak'])) {
                $sb .= $this->center('Dicetak: ' . $data['waktuCetak']) . "\n";
            }
        }

        $sb .= $this->center($data['namaToko']) . "\n";

        foreach ($data['alamat'] as $line) {
            foreach ($this->wrap($line) as $wrapped) {
                $sb .= $this->center($wrapped) . "\n";
            }
        }

        $sb .= str_repeat('-', self::WIDTH) . "\n";
        $sb .= $this->line("No   : " . $data['nomor']) . "\n";
        $sb .= $this->line("Tgl  : " . $data['tanggal']) . "\n";
        $sb .= $this->line("Kasir: " . $data['kasir']) . "\n";
        $sb .= str_repeat('-', self::WIDTH) . "\n";

        foreach ($data['items'] as $item) {
            $name = $item['nama'] ?? '';
            $row = sprintf("%-13.13s%3d x %7s %7s",
                $name,
                $item['qty'],
                $this->formatMoney($item['harga']),
                $this->formatMoney($item['jumlah'])
            );
            $sb .= $row . "\n";
        }

        $sb .= str_repeat('-', self::WIDTH) . "\n";
        $sb .= $this->money('Subtotal', $data['subtotal']) . "\n";

        if ($data['diskonOtomatis'] > 0) {
            $label = 'Diskon ' . rtrim(rtrim(number_format(Transaksi::PERSEN_DISKON, 1, ',', ''), '0'), ',');
            $sb .= $this->money($label . '%', -$data['diskonOtomatis']) . "\n";
        }

        if ($data['diskonManual'] > 0) {
            $sb .= $this->money('Diskon Pemilik', -$data['diskonManual']) . "\n";
        }

        if ($data['pajakNominal'] > 0) {
            $sb .= $this->money('Pajak ' . $this->trimPercent($data['pajakPersen']) . '%', $data['pajakNominal']) . "\n";
        }

        $sb .= $this->money('TOTAL', $data['total']) . "\n";

        if ($data['metode'] === 'TUNAI') {
            $sb .= $this->money('Tunai', $data['tunai']) . "\n";
            $sb .= $this->money('Kembali', $data['kembali']) . "\n";
        } else {
            $sb .= $this->money($data['metode'] ?? 'Non Tunai', $data['total']) . "\n";
        }

        $sb .= str_repeat('-', self::WIDTH) . "\n";

        foreach ($this->wrap($data['footer'] ?? '') as $wrapped) {
            $sb .= $this->center($wrapped) . "\n";
        }

        return $sb;
    }

    public function catatCetak(Transaksi $transaksi, bool $salinan, string $aktor = ''): void
    {
        AuditLog::create([
            'aktor' => $aktor ?: ($transaksi->kasir_nama ?: 'System'),
            'aksi' => $salinan ? 'CETAK_ULANG_STRUK' : 'CETAK_STRUK',
            'detail' => $transaksi->nomor . ($salinan ? ' (salinan)' : ''),
            'waktu' => now(),
        ]);
    }

    public function simpan(Transaksi $transaksi, string $direktori, bool $salinan = false, int $salinanKe = 1, string $aktor = ''): string
    {
        $data = $this->buatData($transaksi, $salinan, $salinanKe);
        $content = $this->render($data);

        if (!is_dir($direktori)) {
            mkdir($direktori, 0755, true);
        }

        $name = $transaksi->nomor . ($salinan ? "-SALINAN-{$salinanKe}" : '') . '.txt';
        $path = $direktori . '/' . $name;

        file_put_contents($path, $content);

        AuditLog::create([
            'aktor' => $aktor ?: ($transaksi->kasir_nama ?? 'System'),
            'aksi' => $salinan ? 'CETAK_ULANG_STRUK' : 'CETAK_STRUK',
            'detail' => $transaksi->nomor . ' -> ' . $path,
            'waktu' => now(),
        ]);

        return $path;
    }

    private function line(string $text): string
    {
        return $this->truncate($text, self::WIDTH);
    }

    private function center(string $text): string
    {
        $value = $this->truncate($text, self::WIDTH);
        $pad = max(0, intdiv(self::WIDTH - strlen($value), 2));
        return str_repeat(' ', $pad) . $value;
    }

    private function money(string $label, int $value): string
    {
        $formatted = $this->formatMoney($value);
        $row = sprintf('%-24s %9s', $this->truncate($label, 24), $formatted);
        return $row;
    }

    private function formatMoney(int $value): string
    {
        return 'Rp' . number_format($value, 0, ',', '.');
    }

    private function truncate(string $text, int $width): string
    {
        if (strlen($text) <= $width) {
            return $text;
        }
        return substr($text, 0, max(0, $width - 3)) . '...';
    }

    private function trimPercent(float $value): string
    {
        if ($value == floor($value)) {
            return (string) (int) $value;
        }
        return number_format($value, 2, '.', '');
    }

    private function wrap(string $text): array
    {
        $result = [];
        $text = trim($text);
        if (empty($text)) {
            return $result;
        }

        while (strlen($text) > self::WIDTH) {
            $cut = strrpos($text, ' ', self::WIDTH);
            if ($cut === false || $cut <= 0) {
                $cut = self::WIDTH;
            }
            $result[] = trim(substr($text, 0, $cut));
            $text = trim(substr($text, $cut));
        }

        if (!empty($text)) {
            $result[] = $text;
        }

        return $result;
    }
}