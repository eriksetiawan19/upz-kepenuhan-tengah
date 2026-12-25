<?php

namespace App\Http\Middleware;

use App\Helpers\ConstantsHelper;
use App\Helpers\ResponseHelper;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Memutus session pengurus/petugas masjid yang akun (atau masjidnya) dinonaktifkan saat sedang login (`active` atau `active:mosque`). */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next, string $guard = ConstantsHelper::GUARD_WEB): Response
    {
        $account = Auth::guard($guard)->user();

        if ($account && !$account->canSignIn()) {
            Auth::guard($guard)->logout();
            $request->session()->regenerateToken();

            $message = 'Akun anda sudah dinonaktifkan, hubungi administrator.';
            if ($request->expectsJson()) {
                return ResponseHelper::errorResponse($message, null, null, 401);
            }

            return redirect()->route('login')->with('login_error', $message);
        }

        return $next($request);
    }
}
