<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" media="(prefers-color-scheme: light)" content="#064e3b">
    <meta name="color-scheme" content="light">
    <title>{{ \App\Models\Pengaturan::getNamaToko() }} — Masuk</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-slate-950 antialiased">
    <div class="relative flex min-h-dvh items-center justify-center overflow-hidden px-4 py-8 sm:py-12">
        <div class="pointer-events-none absolute -left-32 -top-32 h-96 w-96 rounded-full bg-emerald-500/25 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-40 -right-24 h-96 w-96 rounded-full bg-teal-400/20 blur-3xl"></div>

        <div class="relative w-full max-w-5xl overflow-hidden rounded-3xl border border-white/10 bg-white shadow-2xl shadow-slate-950/40 md:grid md:grid-cols-[1.05fr_.95fr]">
            <div class="relative hidden flex-col justify-between overflow-hidden bg-gradient-to-br from-emerald-600 via-emerald-700 to-slate-950 p-10 text-white md:flex">
                <div class="absolute -right-20 top-16 h-64 w-64 rounded-full bg-white/10 blur-2xl"></div>
                <div class="relative flex items-center gap-3">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white/15 text-lg font-extrabold ring-1 ring-white/20">SM</div>
                    <div>
                        <p class="text-lg font-semibold">{{ \App\Models\Pengaturan::getNamaToko() }}</p>
                        <p class="text-sm text-emerald-100">Point of Sale</p>
                    </div>
                </div>
                <div class="relative">
                    <h2 class="max-w-sm text-3xl font-bold leading-tight tracking-tight">Satu tempat untuk kasir, gudang, dan laporan toko.</h2>
                    <p class="mt-4 max-w-sm text-sm leading-relaxed text-emerald-100">Kelola penjualan, stok, retur, shift kasir, dan pembayaran pemasok dengan catatan yang rapi.</p>
                    <div class="mt-8 grid grid-cols-3 gap-3 text-center text-xs">
                        <div class="rounded-2xl bg-white/10 p-3 ring-1 ring-white/10"><p class="text-base font-bold">POS</p><p class="mt-0.5 text-emerald-100">Cepat</p></div>
                        <div class="rounded-2xl bg-white/10 p-3 ring-1 ring-white/10"><p class="text-base font-bold">Stok</p><p class="mt-0.5 text-emerald-100">Akurat</p></div>
                        <div class="rounded-2xl bg-white/10 p-3 ring-1 ring-white/10"><p class="text-base font-bold">Laporan</p><p class="mt-0.5 text-emerald-100">Rapi</p></div>
                    </div>
                </div>
                <p class="relative text-xs text-emerald-200">&copy; {{ date('Y') }} {{ \App\Models\Pengaturan::getNamaToko() }}</p>
            </div>

            <div class="p-7 sm:p-10">
                <div class="mb-8 flex items-center gap-3 md:hidden">
                    <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-600 text-sm font-extrabold text-white">SM</div>
                    <div>
                        <p class="text-lg font-bold text-slate-900">{{ \App\Models\Pengaturan::getNamaToko() }}</p>
                        <p class="text-sm text-slate-500">Point of Sale</p>
                    </div>
                </div>
                {{ $slot }}
            </div>
        </div>
    </div>
</body>
</html>
