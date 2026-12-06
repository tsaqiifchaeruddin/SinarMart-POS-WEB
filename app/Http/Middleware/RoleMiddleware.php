<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Enums\Peran;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        if (! auth()->user()->aktif) {
            auth()->guard('web')->logout();

            return redirect()->route('login')->withErrors(['username' => 'Akun Anda dinonaktifkan.']);
        }

        $userRole = auth()->user()->peran;

        if ($userRole instanceof Peran) {
            $userRole = $userRole->value;
        }

        $allowedRoles = array_map(fn ($r) => $r instanceof Peran ? $r->value : $r, $roles);

        if (!in_array($userRole, $allowedRoles)) {
            abort(403, 'Akses ditolak. Peran tidak diizinkan.');
        }

        return $next($request);
    }
}