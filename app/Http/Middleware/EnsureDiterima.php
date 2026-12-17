<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Untuk menu peserta magang (absensi, logbook, dst).
 * Peserta yang belum diterima dikembalikan ke halaman pendaftaran.
 */
class EnsureDiterima
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->sudahDiterima()) {
            return redirect()->route('pendaftaran.index');
        }

        return $next($request);
    }
}
