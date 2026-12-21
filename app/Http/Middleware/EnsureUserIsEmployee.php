<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsEmployee
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->user()?->is_admin, 403, 'Administrator tidak menggunakan fitur presensi pegawai.');
        abort_unless($request->user()?->account_status === 'active', 403, 'Akun pegawai belum aktif.');

        return $next($request);
    }
}
