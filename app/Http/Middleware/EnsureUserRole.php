<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    /**
     * Batasi akses rute berdasarkan peran pengguna (RBAC).
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user || !in_array($user->role, $roles, true)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Otorisasi ditolak: Anda tidak memiliki hak akses untuk tindakan ini.',
                ], 403);
            }

            abort(403, 'Otorisasi ditolak: Anda tidak memiliki hak akses untuk mengakses halaman atau tindakan ini.');
        }

        return $next($request);
    }
}
