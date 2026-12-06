<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Pengguna;
use Illuminate\Http\Request;

class PenggunaController extends Controller
{
    public function index()
    {
        $penggunas = Pengguna::orderBy('peran')->orderBy('nama')->paginate(20);

        return view('pemilik.pengguna.index', compact('penggunas'));
    }

    public function create()
    {
        return view('pemilik.pengguna.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'username' => 'required|string|alpha_dash|max:50|unique:pengguna,username',
            'password' => 'required|string|min:8|confirmed',
            'nama' => 'required|string|max:100',
            'peran' => 'required|in:pemilik,kasir,admin_gudang',
            'aktif' => 'boolean',
        ]);

        $pengguna = Pengguna::create([
            'username' => $request->username,
            'password' => $request->password,
            'nama' => $request->nama,
            'peran' => $request->peran,
            'aktif' => $request->boolean('aktif'),
        ]);

        $this->catat('TAMBAH_PENGGUNA', $pengguna->username . ' (' . $pengguna->peran->value . ')');

        return redirect()->route('pemilik.pengguna.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(Pengguna $pengguna)
    {
        return view('pemilik.pengguna.edit', compact('pengguna'));
    }

    public function update(Request $request, Pengguna $pengguna)
    {
        $request->validate([
            'username' => 'required|string|alpha_dash|max:50|unique:pengguna,username,' . $pengguna->id,
            'password' => 'nullable|string|min:8|confirmed',
            'nama' => 'required|string|max:100',
            'peran' => 'required|in:pemilik,kasir,admin_gudang',
            'aktif' => 'boolean',
        ]);

        $data = [
            'username' => $request->username,
            'nama' => $request->nama,
            'peran' => $request->peran,
            'aktif' => $request->boolean('aktif'),
        ];

        if ($request->filled('password')) {
            $data['password'] = $request->password;
        }

        if ($pengguna->id === auth()->id() && ! $data['aktif']) {
            return back()->withErrors(['aktif' => 'Tidak bisa menonaktifkan akun sendiri.'])->withInput();
        }

        // Jangan sampai toko kehilangan pemilik aktif terakhir.
        $kehilanganPemilikAktif = $pengguna->isPemilik()
            && $pengguna->aktif
            && ($data['peran'] !== 'pemilik' || ! $data['aktif']);

        if ($kehilanganPemilikAktif) {
            $pemilikAktif = Pengguna::where('peran', 'pemilik')->where('aktif', true)->count();

            if ($pemilikAktif <= 1) {
                return back()->withErrors([
                    'peran' => 'Harus ada minimal satu Pemilik aktif.',
                    'aktif' => 'Harus ada minimal satu Pemilik aktif.',
                ])->withInput();
            }
        }

        $pengguna->update($data);

        $this->catat('UBAH_PENGGUNA', $pengguna->username . ' (' . $pengguna->peran->value . ')');

        return redirect()->route('pemilik.pengguna.index')->with('success', 'Pengguna berhasil diupdate.');
    }

    public function destroy(Pengguna $pengguna)
    {
        if ($pengguna->id === auth()->id()) {
            return back()->withErrors(['error' => 'Tidak bisa menonaktifkan akun sendiri.']);
        }

        if ($pengguna->isPemilik()) {
            $pemilikAktif = Pengguna::where('peran', 'pemilik')->where('aktif', true)->count();

            if ($pemilikAktif <= 1) {
                return back()->withErrors(['error' => 'Harus ada minimal satu Pemilik aktif.']);
            }
        }

        // Riwayat transaksi terikat ke kasir_id; menghapus user akan
        // menghancurkan data penjualan, jadi akun hanya dinonaktifkan.
        $pengguna->update(['aktif' => false]);

        $this->catat('NONAKTIFKAN_PENGGUNA', $pengguna->username);

        return redirect()->route('pemilik.pengguna.index')->with('success', 'Pengguna dinonaktifkan.');
    }

    private function catat(string $aksi, string $detail): void
    {
        AuditLog::create([
            'aktor' => auth()->user()->nama,
            'aksi' => $aksi,
            'detail' => $detail,
            'waktu' => now(),
        ]);
    }
}
