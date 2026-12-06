<?php

namespace App\Http\Controllers\Kasir;

use App\Enums\TipeMutasiKas;
use App\Exceptions\ShiftException;
use App\Exceptions\ValidationException;
use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Services\ShiftService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ShiftController extends Controller
{
    public function __construct(protected ShiftService $shiftService)
    {
    }

    public function bukaForm()
    {
        if ($this->shiftService->getShiftTerbuka(auth()->user())) {
            return redirect()->route('kasir.dashboard')->with('error', 'Anda sudah memiliki shift terbuka.');
        }

        return view('kasir.shift.buka');
    }

    public function buka(Request $request)
    {
        $request->validate([
            'modal_awal' => 'required|integer|min:0|max:100000000',
        ]);

        try {
            $this->shiftService->bukaShift(auth()->user(), (int) $request->modal_awal);

            return redirect()->route('kasir.dashboard')->with('success', 'Shift berhasil dibuka.');
        } catch (ValidationException|ShiftException $e) {
            return back()->withErrors(['modal_awal' => $e->getMessage()])->withInput();
        }
    }

    public function tutupForm()
    {
        try {
            $shift = $this->shiftService->previewTutup(auth()->user());
        } catch (ShiftException $e) {
            return redirect()->route('kasir.dashboard')->with('error', $e->getMessage());
        }

        return view('kasir.shift.tutup', compact('shift'));
    }

    public function tutup(Request $request)
    {
        $request->validate([
            'uang_fisik' => 'required|integer|min:0',
            'catatan' => 'nullable|string|max:500',
        ]);

        try {
            $shift = $this->shiftService->tutupShift(
                auth()->user(),
                (int) $request->uang_fisik,
                $request->catatan ?: '-'
            );

            return redirect()->route('kasir.dashboard')->with(
                'success',
                'Shift ditutup. Selisih kas: Rp' . number_format($shift->selisih, 0, ',', '.')
            );
        } catch (ValidationException|ShiftException $e) {
            return back()->withErrors(['uang_fisik' => $e->getMessage()])->withInput();
        }
    }

    public function mutasi(Request $request)
    {
        $rules = [
            'tipe' => 'required|in:AMBIL,SETOR',
            'jumlah' => 'required|integer|min:1',
            'alasan' => 'required|string|max:255',
        ];

        if ($request->tipe === 'AMBIL') {
            $rules['owner_username'] = 'required|string';
            $rules['owner_password'] = 'required|string';
        }

        $request->validate($rules);

        $disetujuiOleh = auth()->user()->nama;

        if ($request->tipe === 'AMBIL') {
            $owner = Pengguna::where('username', $request->owner_username)->first();

            if (! $owner || ! $owner->isPemilik() || ! $owner->aktif
                || ! Hash::check($request->owner_password, $owner->password)) {
                return back()->withErrors(['owner_username' => 'Username/password Pemilik tidak valid.'])->withInput();
            }

            $disetujuiOleh = $owner->nama . ' (Pemilik)';
        }

        try {
            $shift = $this->shiftService->muatShiftBerjalan(auth()->user());

            $this->shiftService->catatMutasi(
                $shift,
                TipeMutasiKas::from($request->tipe),
                (int) $request->jumlah,
                $request->alasan,
                $disetujuiOleh
            );

            return back()->with('success', 'Mutasi kas berhasil dicatat.');
        } catch (ValidationException|ShiftException $e) {
            return back()->withErrors(['mutasi' => $e->getMessage()])->withInput();
        }
    }
}
