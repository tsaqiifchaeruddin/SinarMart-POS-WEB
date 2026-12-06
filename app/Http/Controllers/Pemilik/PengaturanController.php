<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\PengaturanService;

class PengaturanController extends Controller
{
    protected PengaturanService $pengaturanService;

    public function __construct(PengaturanService $pengaturanService)
    {
        $this->pengaturanService = $pengaturanService;
    }

    public function index()
    {
        $settings = $this->pengaturanService->semua();
        return view('pemilik.pengaturan.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'toko_nama' => ['required', 'string', 'max:100'],
            'toko_alamat1' => ['nullable', 'string', 'max:150'],
            'toko_alamat2' => ['nullable', 'string', 'max:150'],
            'toko_alamat3' => ['nullable', 'string', 'max:150'],
            'struk_footer' => ['nullable', 'string', 'max:300'],
            'pajak_persen' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        try {
            $this->pengaturanService->simpan(auth()->user(), [
                'toko.nama' => $data['toko_nama'],
                'toko.alamat1' => $data['toko_alamat1'] ?? '',
                'toko.alamat2' => $data['toko_alamat2'] ?? '',
                'toko.alamat3' => $data['toko_alamat3'] ?? '',
                'struk.footer' => $data['struk_footer'] ?? '',
                'pajak.persen' => (string) $data['pajak_persen'],
            ]);

            return back()->with('success', 'Pengaturan berhasil disimpan.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }
}
