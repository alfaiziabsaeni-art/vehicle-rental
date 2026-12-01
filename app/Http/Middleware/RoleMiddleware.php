<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Cek apakah role user yang login boleh membuka halaman ini.
     *
     * Cara pakai di routes/web.php:
     *   ->middleware('role:admin')                 hanya admin
     *   ->middleware('role:tenant')                hanya tenant
     *   ->middleware('role:admin,field_worker')    admin ATAU field worker
     *
     * Nilai role diambil dari kolom `role` di tabel users:
     * tenant, admin, atau field_worker.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // Belum login -> arahkan ke halaman login
        if (! $user) {
            return redirect()->route('login');
        }

        // Role user tidak ada di daftar role yang diizinkan -> tolak (403)
        if (! in_array($user->role, $roles)) {
            abort(403, 'Kamu tidak punya akses ke halaman ini.');
        }

        return $next($request);
    }
}
