<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class PreventConcurrentScans
{
    private const LOCK_SECONDS = 30;

    private const WAIT_SECONDS = 5;

    /**
     * Memproses kiriman absen milik satu pengguna secara bergantian agar
     * kiriman yang tiba bersamaan tidak tercatat dua kali.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $lock = Cache::lock('attendance-scan:'.$request->user()->id, self::LOCK_SECONDS);

        try {
            $lock->block(self::WAIT_SECONDS);
        } catch (LockTimeoutException) {
            return redirect()
                ->back(fallback: route('dashboard'))
                ->with('toast', [
                    'type' => 'error',
                    'message' => 'Absensi Anda sebelumnya masih diproses. Tunggu sebentar lalu coba lagi.',
                ]);
        }

        try {
            return $next($request);
        } finally {
            $lock->release();
        }
    }
}
