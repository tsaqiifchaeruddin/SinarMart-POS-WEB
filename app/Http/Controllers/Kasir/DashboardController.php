<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\ShiftService;
use App\Services\TransaksiService;
use App\Services\StrukService;
use App\Models\Transaksi;
use App\Models\Barang;
use App\Models\Pengguna;
use App\Enums\Peran;
use App\Exceptions\ValidationException;
use App\Exceptions\ShiftException;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\ImmutableTransactionException;
use App\Exceptions\InvalidPaymentException;

class DashboardController extends Controller
{
    protected ShiftService $shiftService;
    protected TransaksiService $transaksiService;

    public function __construct(ShiftService $shiftService, TransaksiService $transaksiService)
    {
        $this->shiftService = $shiftService;
        $this->transaksiService = $transaksiService;
    }

    public function index()
    {
        $shift = $this->shiftService->getShiftTerbuka(auth()->user());

        if ($shift) {
            $shift = $this->shiftService->muatShiftBerjalan(auth()->user());
        }

        return view('kasir.dashboard', compact('shift'));
    }
}