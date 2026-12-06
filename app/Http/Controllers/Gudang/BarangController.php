<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Barang;
use App\Models\Kategori;
use App\Models\HargaLog;
use App\Models\PenyesuaianStok;
use Illuminate\Support\Facades\DB;

class BarangController extends Controller
{
    public function index(Request $request)
    {
        $query = Barang::with('kategori');

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('kode', 'like', "%{$request->search}%")
                  ->orWhere('nama', 'like', "%{$request->search}%")
                  ->orWhere('barcode', 'like', "%{$request->search}%");
            });
        }

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->kategori_id);
        }

        if ($request->filled('status')) {
            $query->where('aktif', $request->status === 'aktif');
        }

        $barangs = $query->orderBy('nama')->paginate(20)->withQueryString();
        $kategoris = Kategori::orderBy('nama')->get();

        return view('gudang.barang.index', compact('barangs', 'kategoris'));
    }

    public function create()
    {
        $kategoris = Kategori::orderBy('nama')->get();
        $canManagePrice = auth()->user()->isPemilik();

        return view('gudang.barang.create', compact('kategoris', 'canManagePrice'));
    }

    public function store(Request $request)
    {
        $canManagePrice = auth()->user()->isPemilik();

        $rules = [
            'kode' => 'required|string|max:50|unique:barang,kode',
            'barcode' => 'nullable|string|max:100|unique:barang,barcode',
            'nama' => 'required|string|max:150',
            'kategori_id' => 'required|exists:kategori,id',
            'satuan' => 'required|string|max:20',
            'harga_beli' => 'required|integer|min:0',
            'stok' => 'required|integer|min:0',
            'aktif' => 'boolean',
        ];

        if ($canManagePrice) {
            $rules['harga_jual'] = 'required|integer|min:0';
            $rules['stok_minimum'] = 'required|integer|min:0';
        }

        $data = $request->validate($rules);

        if (! $canManagePrice) {
            $data['harga_jual'] = 0;
            $data['stok_minimum'] = 0;
        }

        if ($canManagePrice && $data['harga_jual'] > 0 && $data['harga_jual'] < $data['harga_beli']) {
            return back()->withErrors(['harga_jual' => 'Harga jual tidak boleh lebih rendah dari harga beli.'])->withInput();
        }

        $data['aktif'] = $request->boolean('aktif');

        Barang::create($data);

        $message = $canManagePrice
            ? 'Barang berhasil ditambahkan.'
            : 'Barang berhasil ditambahkan. Pemilik perlu menetapkan harga jual sebelum barang dijual.';

        return redirect()->route('gudang.barang.index')->with('success', $message);
    }

    public function edit(Barang $barang)
    {
        $kategoris = Kategori::orderBy('nama')->get();
        $canManagePrice = auth()->user()->isPemilik();

        return view('gudang.barang.edit', compact('barang', 'kategoris', 'canManagePrice'));
    }

    public function update(Request $request, Barang $barang)
    {
        $canManagePrice = auth()->user()->isPemilik();

        $rules = [
            'kode' => 'required|string|max:50|unique:barang,kode,' . $barang->id,
            'barcode' => 'nullable|string|max:100|unique:barang,barcode,' . $barang->id,
            'nama' => 'required|string|max:150',
            'kategori_id' => 'required|exists:kategori,id',
            'satuan' => 'required|string|max:20',
            'harga_beli' => 'required|integer|min:0',
            'stok' => 'required|integer|min:0',
            'aktif' => 'boolean',
        ];

        if ($canManagePrice) {
            $rules['harga_jual'] = 'required|integer|min:0';
            $rules['stok_minimum'] = 'required|integer|min:0';
        }

        $data = $request->validate($rules);

        if (! $canManagePrice) {
            unset($data['harga_jual'], $data['stok_minimum']);
        }

        if ($canManagePrice && $data['harga_jual'] > 0 && $data['harga_jual'] < $data['harga_beli']) {
            return back()->withErrors(['harga_jual' => 'Harga jual tidak boleh lebih rendah dari harga beli.'])->withInput();
        }

        $oldHargaBeli = $barang->harga_beli;
        $oldHargaJual = $barang->harga_jual;
        $oldStok = $barang->stok;

        $data['aktif'] = $request->boolean('aktif');

        DB::transaction(function () use ($barang, $data, $oldStok, $oldHargaBeli, $oldHargaJual) {
            $barang->update($data);

            if ($oldStok !== $barang->stok) {
                PenyesuaianStok::create([
                    'barang_id' => $barang->id,
                    'stok_lama' => $oldStok,
                    'stok_baru' => $barang->stok,
                    'alasan' => 'Koreksi stok dari master barang',
                    'oleh' => auth()->user()->nama,
                    'waktu' => now(),
                ]);
            }

            if ($oldHargaBeli !== $barang->harga_beli || $oldHargaJual !== $barang->harga_jual) {
                HargaLog::create([
                    'barang_id' => $barang->id,
                    'harga_beli_lama' => $oldHargaBeli,
                    'harga_beli_baru' => $barang->harga_beli,
                    'harga_jual_lama' => $oldHargaJual,
                    'harga_jual_baru' => $barang->harga_jual,
                    'diubah_oleh' => auth()->user()->nama,
                    'alasan' => 'Update harga dari master barang',
                    'waktu' => now(),
                ]);
            }
        });

        return redirect()->route('gudang.barang.index')->with('success', 'Barang berhasil diupdate.');
    }

    public function nonaktifkan(Barang $barang)
    {
        $barang->update(['aktif' => false]);

        return redirect()->route('gudang.barang.index')->with('success', 'Barang dinonaktifkan.');
    }
}
