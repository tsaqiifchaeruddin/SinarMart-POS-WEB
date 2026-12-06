<x-guest-layout>
    <div class="mb-7">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Masuk ke kasir</h1>
        <p class="mt-1.5 text-sm leading-relaxed text-slate-500">Gunakan akun yang diberikan Pemilik toko.</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <div>
            <label for="username" class="label">Username</label>
            <input id="username" class="input input-lg" type="text" name="username"
                   value="{{ old('username') }}" required autofocus autocomplete="username"
                   autocapitalize="none" autocorrect="off" spellcheck="false" placeholder="mis. kasir1">
            @error('username')
                <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="label">Password</label>
            <input id="password" class="input input-lg" type="password" name="password"
                   required autocomplete="current-password" placeholder="••••••••">
            @error('password')
                <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <label for="remember_me" class="flex items-center gap-2.5 text-sm text-slate-600">
            <input id="remember_me" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" name="remember">
            <span>Ingat saya di perangkat ini</span>
        </label>

        <button type="submit" class="btn-primary w-full py-3 text-base">
            Masuk ke Sistem
        </button>
    </form>

    <div class="mt-7 rounded-2xl border border-slate-200 bg-slate-50 p-4">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Akun demo</p>
        <div class="mt-2 grid grid-cols-1 gap-1 text-xs text-slate-600 sm:grid-cols-3">
            <span><strong class="text-slate-800">pemilik</strong> / owner123</span>
            <span><strong class="text-slate-800">kasir1</strong> / kasir123</span>
            <span><strong class="text-slate-800">gudang1</strong> / gudang123</span>
        </div>
    </div>

    <p class="mt-6 text-center text-xs text-slate-400">Lupa password? Hubungi Pemilik toko untuk pengaturan ulang.</p>
</x-guest-layout>
