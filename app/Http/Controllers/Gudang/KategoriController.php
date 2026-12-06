<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use Illuminate\Http\Request;

class KategoriController extends Controller
{
    public function index()
    {
        $kategoris = Kategori::withCount('barang')->orderBy('nama')->paginate(20);

        return view('gudang.kategori.index', compact('kategoris'));
    }

    public function create()
    {
        return view('gudang.kategori.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:100|unique:kategori,nama',
        ]);

        Kategori::create(['nama' => $request->nama]);

        return redirect()->route('gudang.kategori.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Kategori $kategori)
    {
        return view('gudang.kategori.edit', compact('kategori'));
    }

    public function update(Request $request, Kategori $kategori)
    {
        $request->validate([
            'nama' => 'required|string|max:100|unique:kategori,nama,' . $kategori->id,
        ]);

        $kategori->update(['nama' => $request->nama]);

        return redirect()->route('gudang.kategori.index')->with('success', 'Kategori berhasil diupdate.');
    }
}
