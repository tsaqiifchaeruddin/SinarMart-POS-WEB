<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" media="(prefers-color-scheme: light)" content="#0f172a">
    <meta name="theme-color" media="(prefers-color-scheme: dark)" content="#020617">
    <meta name="color-scheme" content="light">
    <title>@yield('title', 'Dashboard') — {{ \App\Models\Pengaturan::getNamaToko() }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="h-full bg-slate-100 font-sans text-slate-800 antialiased" x-data="{ sidebar: false }" @keydown.escape.window="sidebar = false">
@php
    $user = auth()->user();
    $items = [];
    $bottomItems = [];

    if ($user->isPemilik()) {
        $items = [
            ['label' => 'Dashboard', 'route' => 'pemilik.dashboard', 'match' => 'pemilik.dashboard', 'icon' => 'home'],
            ['label' => 'Transaksi', 'route' => 'pemilik.transaksi.index', 'match' => 'pemilik.transaksi.*', 'icon' => 'receipt'],
            ['label' => 'Retur', 'route' => 'pemilik.retur.index', 'match' => 'pemilik.retur.*', 'icon' => 'return'],
            ['label' => 'Penerimaan', 'route' => 'pemilik.penerimaan.index', 'match' => 'pemilik.penerimaan.*', 'icon' => 'truck'],
            ['label' => 'Kelola Harga', 'route' => 'gudang.barang.index', 'match' => 'gudang.barang.*', 'icon' => 'box'],
            ['label' => 'Shift Kasir', 'route' => 'pemilik.shift.index', 'match' => 'pemilik.shift.*', 'icon' => 'clock'],
            ['label' => 'Laporan', 'route' => 'pemilik.laporan', 'match' => 'pemilik.laporan', 'icon' => 'chart'],
            ['label' => 'Produk Terlaris', 'route' => 'pemilik.laporan.produk-terlaris', 'match' => 'pemilik.laporan.produk-terlaris', 'icon' => 'chart'],
            ['label' => 'Pengguna', 'route' => 'pemilik.pengguna.index', 'match' => 'pemilik.pengguna.*', 'icon' => 'users'],
            ['label' => 'Pengaturan', 'route' => 'pemilik.pengaturan', 'match' => 'pemilik.pengaturan*', 'icon' => 'settings'],
        ];
        $bottomItems = [
            ['label' => 'Dashboard', 'route' => 'pemilik.dashboard', 'match' => 'pemilik.dashboard', 'icon' => 'home'],
            ['label' => 'Transaksi', 'route' => 'pemilik.transaksi.index', 'match' => 'pemilik.transaksi.*', 'icon' => 'receipt'],
            ['label' => 'Retur', 'route' => 'pemilik.retur.index', 'match' => 'pemilik.retur.*', 'icon' => 'return'],
            ['label' => 'Laporan', 'route' => 'pemilik.laporan', 'match' => 'pemilik.laporan*', 'icon' => 'chart'],
        ];
    } elseif ($user->isKasir()) {
        $shiftOpen = $user->shifts()->where('status', 'BUKA')->exists();
        $items = [
            ['label' => 'Dashboard', 'route' => 'kasir.dashboard', 'match' => 'kasir.dashboard', 'icon' => 'home'],
            ['label' => 'Transaksi Baru', 'route' => 'kasir.transaksi.create', 'match' => 'kasir.transaksi.*', 'icon' => 'cart'],
            ['label' => 'Retur Barang', 'route' => 'kasir.retur.create', 'match' => 'kasir.retur.*', 'icon' => 'return'],
            ['label' => $shiftOpen ? 'Tutup Shift' : 'Buka Shift', 'route' => $shiftOpen ? 'kasir.shift.tutup.form' : 'kasir.shift.buka.form', 'match' => 'kasir.shift.*', 'icon' => 'clock'],
        ];
        $bottomItems = [
            ['label' => 'Dashboard', 'route' => 'kasir.dashboard', 'match' => 'kasir.dashboard', 'icon' => 'home'],
            ['label' => 'Kasir', 'route' => 'kasir.transaksi.create', 'match' => 'kasir.transaksi.*', 'icon' => 'cart'],
            ['label' => 'Retur', 'route' => 'kasir.retur.create', 'match' => 'kasir.retur.*', 'icon' => 'return'],
            ['label' => $shiftOpen ? 'Tutup' : 'Buka', 'route' => $shiftOpen ? 'kasir.shift.tutup.form' : 'kasir.shift.buka.form', 'match' => 'kasir.shift.*', 'icon' => 'clock'],
        ];
    } else {
        $items = [
            ['label' => 'Dashboard', 'route' => 'gudang.dashboard', 'match' => 'gudang.dashboard', 'icon' => 'home'],
            ['label' => 'Kelola Barang', 'route' => 'gudang.barang.index', 'match' => 'gudang.barang.*', 'icon' => 'box'],
            ['label' => 'Penerimaan', 'route' => 'gudang.penerimaan.index', 'match' => 'gudang.penerimaan.*', 'icon' => 'truck'],
            ['label' => 'Retur Pemasok', 'route' => 'gudang.retur-pemasok.index', 'match' => 'gudang.retur-pemasok.*', 'icon' => 'return'],
            ['label' => 'Pesanan Pembelian', 'route' => 'gudang.pesanan.index', 'match' => 'gudang.pesanan.*', 'icon' => 'clipboard'],
            ['label' => 'Pemasok', 'route' => 'gudang.pemasok.index', 'match' => 'gudang.pemasok.*', 'icon' => 'users'],
            ['label' => 'Kategori', 'route' => 'gudang.kategori.index', 'match' => 'gudang.kategori.*', 'icon' => 'box'],
        ];
        $bottomItems = [
            ['label' => 'Dashboard', 'route' => 'gudang.dashboard', 'match' => 'gudang.dashboard', 'icon' => 'home'],
            ['label' => 'Barang', 'route' => 'gudang.barang.index', 'match' => 'gudang.barang.*', 'icon' => 'box'],
            ['label' => 'Penerimaan', 'route' => 'gudang.penerimaan.index', 'match' => 'gudang.penerimaan.*', 'icon' => 'truck'],
            ['label' => 'Pesanan', 'route' => 'gudang.pesanan.index', 'match' => 'gudang.pesanan.*', 'icon' => 'clipboard'],
        ];
    }
@endphp

<div class="min-h-dvh lg:flex">
    <aside class="fixed inset-y-0 left-0 z-50 flex w-72 transform flex-col bg-slate-950 text-slate-300 shadow-2xl shadow-slate-950/30 transition-transform duration-300 ease-out lg:sticky lg:top-0 lg:h-dvh lg:translate-x-0 lg:shadow-none"
           :class="sidebar ? 'translate-x-0' : '-translate-x-full'" aria-label="Navigasi utama">
        <div class="flex h-20 shrink-0 items-center gap-3 border-b border-white/10 px-5">
            <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-400 to-emerald-600 text-sm font-extrabold text-white shadow-lg shadow-emerald-900/30">SM</div>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-white">{{ \App\Models\Pengaturan::getNamaToko() }}</p>
                <p class="text-xs text-slate-400">Point of Sale</p>
            </div>
            <button type="button" @click="sidebar = false" class="rounded-xl p-2 text-slate-400 hover:bg-white/10 hover:text-white lg:hidden" aria-label="Tutup menu">
                <x-icon name="x" />
            </button>
        </div>

        <div class="border-b border-white/10 px-5 py-4">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-white/10 text-sm font-bold text-emerald-200 ring-1 ring-white/10">
                    {{ strtoupper(substr($user->nama, 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-white">{{ $user->nama }}</p>
                    <p class="text-xs text-emerald-400">{{ $user->peran->label() }}</p>
                </div>
            </div>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto overscroll-contain px-3 py-4">
            @foreach($items as $item)
                <a href="{{ route($item['route']) }}"
                   class="nav-link {{ request()->routeIs($item['match']) ? 'nav-link-active' : '' }}">
                    <x-icon :name="$item['icon']" class="nav-icon" />
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>

        <div class="shrink-0 border-t border-white/10 p-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))]">
            <a href="{{ route('profile.edit') }}" class="nav-link mb-1">
                <x-icon name="user" class="nav-icon" />
                <span>Profil Saya</span>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="nav-link w-full text-rose-300 hover:bg-rose-500/10 hover:text-rose-200">
                    <x-icon name="logout" class="nav-icon text-rose-400" />
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <div x-show="sidebar" x-cloak x-transition.opacity @click="sidebar = false" class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-sm lg:hidden"></div>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="no-print sticky top-0 z-30 border-b border-slate-200/80 bg-white/85 backdrop-blur-xl supports-[backdrop-filter]:bg-white/70">
            <div class="flex h-16 items-center gap-3 px-4 pt-[env(safe-area-inset-top)] sm:px-6 lg:h-[4.5rem] lg:px-8">
                <button type="button" @click="sidebar = true" class="rounded-xl p-2.5 text-slate-600 transition hover:bg-slate-100 active:scale-95 lg:hidden" aria-label="Buka menu">
                    <x-icon name="menu" class="h-6 w-6" />
                </button>
                <div class="min-w-0 flex-1">
                    <p class="hidden text-[11px] font-semibold uppercase tracking-widest text-emerald-600 sm:block">{{ $user->peran->label() }}</p>
                    <h1 class="truncate text-lg font-bold tracking-tight text-slate-900">@yield('title', 'Dashboard')</h1>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 rounded-full border border-slate-200 bg-white p-1 pr-3 shadow-sm transition hover:border-emerald-200 hover:bg-emerald-50/40">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-600 text-xs font-bold text-white">{{ strtoupper(substr($user->nama, 0, 1)) }}</span>
                        <span class="hidden max-w-32 truncate text-sm font-medium text-slate-700 sm:block">{{ $user->nama }}</span>
                    </a>
                </div>
            </div>
        </header>

        <main class="flex-1 px-4 pb-28 pt-5 sm:px-6 lg:px-8 lg:pb-10 lg:pt-7">
            @if(session('success'))
                <div class="flash mb-5 border-emerald-200 bg-emerald-50 text-emerald-800" x-data="{ show: true }" x-show="show" x-transition>
                    <x-icon name="check" class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" />
                    <p class="flex-1">{{ session('success') }}</p>
                    <button type="button" @click="show = false" class="rounded-lg p-1 text-emerald-600 hover:bg-emerald-100" aria-label="Tutup">
                        <x-icon name="x" class="h-4 w-4" />
                    </button>
                </div>
            @endif

            @if(session('error'))
                <div class="flash mb-5 border-rose-200 bg-rose-50 text-rose-800" x-data="{ show: true }" x-show="show" x-transition>
                    <x-icon name="warning" class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" />
                    <p class="flex-1">{{ session('error') }}</p>
                    <button type="button" @click="show = false" class="rounded-lg p-1 text-rose-600 hover:bg-rose-100" aria-label="Tutup">
                        <x-icon name="x" class="h-4 w-4" />
                    </button>
                </div>
            @endif

            @if($errors->any())
                <div class="flash mb-5 border-rose-200 bg-rose-50 text-rose-800" x-data="{ show: true }" x-show="show" x-transition>
                    <x-icon name="warning" class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" />
                    <div class="flex-1">
                        <p class="font-semibold">Periksa kembali input Anda</p>
                        <ul class="mt-1 list-disc space-y-0.5 pl-5 text-rose-700">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <button type="button" @click="show = false" class="rounded-lg p-1 text-rose-600 hover:bg-rose-100" aria-label="Tutup">
                        <x-icon name="x" class="h-4 w-4" />
                    </button>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="no-print hidden border-t border-slate-200/80 px-6 py-4 text-xs text-slate-500 lg:block">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4">
                <span>&copy; {{ date('Y') }} {{ \App\Models\Pengaturan::getNamaToko() }}</span>
                <span>Sistem Kasir &middot; {{ now()->translatedFormat('d F Y, H:i') }}</span>
            </div>
        </footer>
    </div>
</div>

<nav class="bottom-nav no-print fixed inset-x-0 bottom-0 z-40 border-t border-slate-200/80 bg-white/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-8px_30px_rgb(15,23,42,0.06)] backdrop-blur-xl lg:hidden" aria-label="Navigasi cepat">
    <div class="grid grid-cols-4">
        @foreach($bottomItems as $item)
            <a href="{{ route($item['route']) }}"
               class="flex min-h-16 flex-col items-center justify-center gap-1 px-1 py-2 text-[11px] font-medium transition {{ request()->routeIs($item['match']) ? 'text-emerald-700' : 'text-slate-500 active:bg-slate-100' }}">
                <span class="flex h-8 w-12 items-center justify-center rounded-full {{ request()->routeIs($item['match']) ? 'bg-emerald-100' : '' }}">
                    <x-icon :name="$item['icon']" class="h-5 w-5" />
                </span>
                {{ $item['label'] }}
            </a>
        @endforeach
    </div>
</nav>

@if($user->isKasir() || $user->isPemilik())
    @include('kasir.partials.offline-queue-script')
@endif

@stack('scripts')
</body>
</html>
