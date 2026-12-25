<?php

namespace App\Http\Middleware;

use App\Helpers\ConstantsHelper;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Halaman login (`guest:web,mosque`) tidak bisa dibuka bila sudah login di salah satu guard; diarahkan ke dashboard-nya. */
class RedirectIfAuthenticated
{
    private const HOME = [
        ConstantsHelper::GUARD_WEB => 'dashboard.index',
        ConstantsHelper::GUARD_MOSQUE => 'mosque.dashboard.index',
    ];

    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        foreach ($guards ?: [ConstantsHelper::GUARD_WEB] as $guard) {
            if (Auth::guard($guard)->check()) {
                return redirect()->route(self::HOME[$guard]);
            }
        }

        return $next($request);
    }
}
