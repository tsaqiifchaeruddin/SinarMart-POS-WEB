@extends('layouts.app')

@section('title', 'Manajemen Pengguna')

@section('content')
<div class="page-wrap">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Manajemen pengguna</h2>
            <p class="mt-1 text-sm text-slate-500">Kelola akun kasir, admin gudang, dan pemilik toko.</p>
        </div>
        <a href="{{ route('pemilik.pengguna.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Tambah Pengguna</a>
    </div>

    <section class="card overflow-hidden">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Username</th>
                        <th class="text-center">Peran</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Terakhir Login</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($penggunas as $pengguna)
                        <tr>
                            <td>
                                <div class="flex items-center gap-2.5">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-600">{{ strtoupper(substr($pengguna->nama, 0, 1)) }}</span>
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-slate-900">{{ $pengguna->nama }}</p>
                                        @if($pengguna->id === auth()->id())
                                            <p class="text-xs text-emerald-600">Akun Anda</p>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="font-mono text-xs text-slate-600">{{ $pengguna->username }}</td>
                            <td class="text-center">
                                <span class="badge bg-slate-100 text-slate-600 ring-slate-200">{{ $pengguna->peran->label() }}</span>
                            </td>
                            <td class="text-center">
                                @if($pengguna->aktif)
                                    <x-status-badge status="DISETUJUI" label="Aktif" />
                                @else
                                    <x-status-badge status="TERTUTUP" label="Nonaktif" />
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-center text-sm text-slate-500">
                                {{ $pengguna->last_login_at?->format('d/m/Y H:i') ?? 'Belum pernah' }}
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-1.5">
                                    @if($pengguna->id !== auth()->id())
                                        <a href="{{ route('pemilik.pengguna.edit', $pengguna) }}" class="btn-secondary btn-sm">Edit</a>
                                        @if($pengguna->aktif)
                                            <form method="POST" action="{{ route('pemilik.pengguna.destroy', $pengguna) }}" onsubmit="return confirm('Nonaktifkan pengguna ini? Riwayat transaksinya tetap tersimpan.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-ghost btn-sm text-rose-600">Nonaktifkan</button>
                                            </form>
                                        @endif
                                    @else
                                        <a href="{{ route('profile.edit') }}" class="btn-secondary btn-sm">Profil</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="px-5 py-14 text-center">
                                    <x-icon name="users" class="mx-auto h-9 w-9 text-slate-300" />
                                    <p class="mt-2 font-medium text-slate-700">Belum ada pengguna</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-4 py-3">{{ $penggunas->links() }}</div>
    </section>
</div>
@endsection
