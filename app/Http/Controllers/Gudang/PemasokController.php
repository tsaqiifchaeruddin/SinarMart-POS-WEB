<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Models\Pemasok;
use Illuminate\Http\Request;

class PemasokController extends Controller
{
    public function index(Request $request)
    {
        $query = Pemasok::withCount('pesanan');

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('nama', 'like', '%' . $request->search . '%')
                    ->orWhere('kode', 'like', '%' . $request->search . '%')
                    ->orWhere('kontak', 'like', '%' . $request->search . '%');
            });
        }

        $pemasoks = $query->orderBy('nama')->paginate(20)->withQueryString();

        return view('gudang.pemasok.index', compact('pemasoks'));
    }

    public function create()
    {
        $nextKode = 'SUP-' . str_pad((string) (Pemasok::max('id') + 1), 2, '0', STR_PAD_LEFT);

        return view('gudang.pemasok.create', compact('nextKode'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kode' => 'required|string|max:20|unique:pemasok,kode',
            'nama' => 'required|string|max:150',
            'kontak' => 'nullable|string|max:50',
            'alamat' => 'nullable|string|max:500',
            'aktif' => 'boolean',
        ]);

        $data['aktif'] = $request->boolean('aktif');

        Pemasok::create($data);

        return redirect()->route('gudang.pemasok.index')->with('success', 'Pemasok berhasil ditambahkan.');
    }

    public function edit(Pemasok $pemasok)
    {
        return view('gudang.pemasok.edit', compact('pemasok'));
    }

    public function update(Request $request, Pemasok $pemasok)
    {
        $data = $request->validate([
            'kode' => 'required|string|max:20|unique:pemasok,kode,' . $pemasok->id,
            'nama' => 'required|string|max:150',
            'kontak' => 'nullable|string|max:50',
            'alamat' => 'nullable|string|max:500',
            'aktif' => 'boolean',
        ]);

        $data['aktif'] = $request->boolean('aktif');
        $pemasok->update($data);

        return redirect()->route('gudang.pemasok.index')->with('success', 'Pemasok berhasil diupdate.');
    }

    public function nonaktifkan(Pemasok $pemasok)
    {
        $pemasok->update(['aktif' => false]);

        return redirect()->route('gudang.pemasok.index')->with('success', 'Pemasok dinonaktifkan.');
    }
}
