@extends('layouts.app')

@section('title', 'Pengaturan Toko')

@section('content')
<div class="page-wrap max-w-3xl">
    <div>
        <h2 class="text-2xl font-bold tracking-tight text-slate-900">Pengaturan toko</h2>
        <p class="mt-1 text-sm text-slate-500">Nama toko, alamat pada struk, footer, dan pajak transaksi.</p>
    </div>

    <form method="POST" action="{{ route('pemilik.pengaturan.update') }}" class="card overflow-hidden">
        @csrf
        @method('PUT')

        <div class="space-y-6 p-5 sm:p-6">
            <section>
                <h3 class="section-title">Informasi toko</h3>
                <p class="helper mt-0.5">Nama dan alamat ini tampil di bagian atas struk.</p>

                <div class="mt-4 grid grid-cols-1 gap-4">
                    <div>
                        <label for="toko_nama" class="label">Nama toko</label>
                        <input id="toko_nama" name="toko_nama" type="text" required maxlength="100"
                               value="{{ old('toko_nama', $settings['toko.nama'] ?? 'Sinar Mart') }}" class="input">
                        @error('toko_nama')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="toko_alamat1" class="label">Alamat baris 1</label>
                        <input id="toko_alamat1" name="toko_alamat1" type="text" maxlength="150"
                               value="{{ old('toko_alamat1', $settings['toko.alamat1'] ?? '') }}" class="input"
                               placeholder="Jl. Melati Raya No. 45">
                        @error('toko_alamat1')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="toko_alamat2" class="label">Alamat baris 2 <span class="font-normal text-slate-400">(opsional)</span></label>
                            <input id="toko_alamat2" name="toko_alamat2" type="text" maxlength="150"
                                   value="{{ old('toko_alamat2', $settings['toko.alamat2'] ?? '') }}" class="input"
                                   placeholder="Kelurahan, kecamatan">
                            @error('toko_alamat2')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="toko_alamat3" class="label">Alamat baris 3 <span class="font-normal text-slate-400">(opsional)</span></label>
                            <input id="toko_alamat3" name="toko_alamat3" type="text" maxlength="150"
                                   value="{{ old('toko_alamat3', $settings['toko.alamat3'] ?? '') }}" class="input"
                                   placeholder="Kota dan kode pos">
                            @error('toko_alamat3')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>
            </section>

            <section class="border-t border-slate-200 pt-6">
                <h3 class="section-title">Transaksi</h3>
                <p class="helper mt-0.5">Pajak dihitung dari subtotal setelah diskon.</p>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="pajak_persen" class="label">Pajak (%)</label>
                        <input id="pajak_persen" name="pajak_persen" type="number" required min="0" max="100" step="0.1"
                               value="{{ old('pajak_persen', $settings['pajak.persen'] ?? '0') }}" class="input" inputmode="decimal">
                        <p class="helper mt-1">Gunakan 0 jika tidak ada pajak, 11 untuk PPN 11%.</p>
                        @error('pajak_persen')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            <section class="border-t border-slate-200 pt-6">
                <h3 class="section-title">Struk</h3>
                <p class="helper mt-0.5">Teks penutup yang dicetak di bagian bawah struk.</p>

                <div class="mt-4">
                    <label for="struk_footer" class="label">Footer struk</label>
                    <textarea id="struk_footer" name="struk_footer" rows="3" maxlength="300" class="input"
                              placeholder="Terima kasih telah berbelanja">{{ old('struk_footer', $settings['struk.footer'] ?? 'Terima kasih, selamat belanja') }}</textarea>
                    @error('struk_footer')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="mt-4 rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-4 font-mono text-[11px] leading-snug text-slate-700">
                    <p class="text-center font-bold uppercase">{{ old('toko_nama', $settings['toko.nama'] ?? 'Sinar Mart') }}</p>
                    <p class="text-center">{{ old('toko_alamat1', $settings['toko.alamat1'] ?? 'Jl. Melati Raya No. 45') }}</p>
                    <p class="text-center">{{ old('toko_alamat2', $settings['toko.alamat2'] ?? '') }}</p>
                    <p class="text-center">{{ old('toko_alamat3', $settings['toko.alamat3'] ?? '') }}</p>
                    <p class="my-2 border-t border-dashed border-slate-300"></p>
                    <p class="text-center">{{ old('struk_footer', $settings['struk.footer'] ?? 'Terima kasih, selamat belanja') }}</p>
                </div>
            </section>
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-200 bg-slate-50/70 px-5 py-4 sm:px-6">
            <button type="submit" class="btn-primary">Simpan Pengaturan</button>
        </div>
    </form>
</div>
@endsection
