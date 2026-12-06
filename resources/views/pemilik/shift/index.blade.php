@extends('layouts.app')

@section('title', 'Manajemen Shift')

@section('content')
<div class="page-wrap">
    <div>
        <h2 class="text-2xl font-bold tracking-tight text-slate-900">Manajemen shift</h2>
        <p class="mt-1 text-sm text-slate-500">Pantau shift kasir, uang laci, dan selisih kas.</p>
    </div>

    <form method="GET" class="card p-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <label for="date_from" class="label">Dari tanggal</label>
                <input id="date_from" name="date_from" type="date" value="{{ request('date_from') }}" class="input">
            </div>
            <div>
                <label for="date_to" class="label">Sampai tanggal</label>
                <input id="date_to" name="date_to" type="date" value="{{ request('date_to') }}" class="input">
            </div>
            <div>
                <label for="kasir_id" class="label">Kasir</label>
                <select id="kasir_id" name="kasir_id" class="input">
                    <option value="">Semua kasir</option>
                    @foreach($kasirs as $kasir)
                        <option value="{{ $kasir->id }}" @selected(request('kasir_id') == $kasir->id)>{{ $kasir->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status" class="label">Status</label>
                <select id="status" name="status" class="input">
                    <option value="">Semua status</option>
                    <option value="BUKA" @selected(request('status') === 'BUKA')>Buka</option>
                    <option value="TERTUTUP" @selected(request('status') === 'TERTUTUP')>Tutup</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn-dark flex-1">Filter</button>
                @if(request()->hasAny(['date_from', 'date_to', 'kasir_id', 'status']))
                    <a href="{{ route('pemilik.shift.index') }}" class="btn-ghost px-3">Reset</a>
                @endif
            </div>
        </div>
    </form>

    <section class="card overflow-hidden">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kasir</th>
                        <th>Waktu Buka</th>
                        <th>Waktu Tutup</th>
                        <th class="text-right">Modal Awal</th>
                        <th class="text-right">Uang Fisik</th>
                        <th class="text-center">Selisih</th>
                        <th class="text-center">Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($shifts as $shift)
                        <tr>
                            <td class="font-medium text-slate-900">{{ $shift->kasir->nama }}</td>
                            <td class="whitespace-nowrap text-slate-600">{{ $shift->waktu_buka->format('d/m/Y H:i') }}</td>
                            <td class="whitespace-nowrap text-slate-600">{{ $shift->waktu_tutup?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td class="whitespace-nowrap text-right text-slate-700">Rp{{ number_format($shift->modal_awal, 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap text-right text-slate-700">{{ $shift->uang_fisik !== null ? 'Rp' . number_format($shift->uang_fisik, 0, ',', '.') : '-' }}</td>
                            <td class="text-center">
                                @if($shift->selisih !== null)
                                    <span class="font-semibold {{ $shift->selisih === 0 ? 'text-emerald-700' : ($shift->selisih > 0 ? 'text-sky-700' : 'text-rose-600') }}">
                                        Rp{{ number_format($shift->selisih, 0, ',', '.') }}
                                    </span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="text-center"><x-status-badge :status="$shift->status" /></td>
                            <td><div class="flex justify-end"><a href="{{ route('pemilik.shift.show', $shift) }}" class="btn-secondary btn-sm">Detail</a></div></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="px-5 py-14 text-center">
                                    <x-icon name="clock" class="mx-auto h-9 w-9 text-slate-300" />
                                    <p class="mt-2 font-medium text-slate-700">Tidak ada shift</p>
                                    <p class="mt-1 text-sm text-slate-500">Ubah filter atau rentang tanggal.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-4 py-3">{{ $shifts->links() }}</div>
    </section>
</div>
@endsection
