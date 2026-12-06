<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\LaporanService;
use App\Services\ShiftService;
use App\Models\Shift;
use App\Models\Pengguna;

class ShiftController extends Controller
{
    protected LaporanService $laporanService;
    protected ShiftService $shiftService;

    public function __construct(LaporanService $laporanService, ShiftService $shiftService)
    {
        $this->laporanService = $laporanService;
        $this->shiftService = $shiftService;
    }

    public function index(Request $request)
    {
        $query = Shift::with('kasir');

        if ($request->filled('date_from')) {
            $query->whereDate('waktu_buka', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('waktu_buka', '<=', $request->date_to);
        }

        if ($request->filled('kasir_id')) {
            $query->where('kasir_id', $request->kasir_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $shifts = $query->orderBy('waktu_buka', 'desc')->paginate(20)->withQueryString();
        $kasirs = Pengguna::where('peran', 'kasir')->orderBy('nama')->get();

        return view('pemilik.shift.index', compact('shifts', 'kasirs'));
    }

    public function show(Shift $shift)
    {
        $detail = $this->laporanService->getShiftDetail($shift);

        return view('pemilik.shift.show', compact('shift', 'detail'));
    }
}