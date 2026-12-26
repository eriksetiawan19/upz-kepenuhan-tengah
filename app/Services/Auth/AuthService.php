<?php

namespace App\Services\Auth;

use App\Helpers\ConstantsHelper;
use App\Helpers\LogHelper;
use App\Helpers\ResponseHelper;
use App\Models\PetugasMasjid;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Satu login untuk kedua guard; jenis akun dikenali dari username:
 * - web    : pengurus UPZ, username atau email.
 * - masjid : petugas masjid, username saja.
 * Username unik di kedua tabel (App\Rules\UniqueUsername). Lockout dihitung per username + IP.
 */
class AuthService
{
    public const MAX_ATTEMPTS = 5;
    public const LOCK_SECONDS = 60;

    /** model, bolehkah login pakai email, route tujuan setelah login, prefix URL area guard. */
    private const GUARDS = [
        ConstantsHelper::GUARD_WEB => [
            'model' => User::class,
            'email' => true,
            'home' => 'dashboard.index',
            'path' => '/u/',
        ],
        ConstantsHelper::GUARD_MASJID => [
            'model' => PetugasMasjid::class,
            'email' => false,
            'home' => 'masjid.dashboard.index',
            'path' => '/m/',
        ],
    ];

    public function login(Request $req): JsonResponse
    {
        $key = $this->throttleKey($req);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            return ResponseHelper::errorResponse(
                "Terlalu banyak percobaan gagal. Coba lagi dalam $seconds detik.",
                'throttle',
                ['second' => $seconds],
                429
            );
        }

        [$guard, $account] = $this->findAccount((string) $req->input('username'), (string) $req->input('password'));

        if (!$account) {
            RateLimiter::hit($key, self::LOCK_SECONDS);
            $left = RateLimiter::remaining($key, self::MAX_ATTEMPTS);

            $message = 'Username/email atau password salah.';
            if ($left > 0 && $left <= 2) {
                $message .= " Sisa $left percobaan.";
            }

            return ResponseHelper::errorResponse($message, 'credential', null, 422);
        }

        if (!$account->canSignIn()) {
            return ResponseHelper::errorResponse('Akun anda nonaktif, hubungi administrator.', 'inactive', null, 403);
        }

        RateLimiter::clear($key);

        Auth::guard($guard)->login($account, $req->boolean('remember'));
        $req->session()->regenerate();

        $account->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $req->ip(),
        ])->saveQuietly();
        LogHelper::login($guard);

        return ResponseHelper::successResponse('Berhasil login', [
            'redirect' => $this->intendedUrl($req, $guard),
        ]);
    }

    /** Akun yang username & password-nya cocok: [guard, akun], atau [null, null]. */
    private function findAccount(string $login, string $password): array
    {
        foreach (self::GUARDS as $guard => $config) {
            $field = $config['email'] && filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
            $account = $config['model']::where($field, $login)->first();

            if ($account && Hash::check($password, $account->password)) {
                return [$guard, $account];
            }
        }

        return [null, null];
    }

    public function logout(Request $req, string $guard = ConstantsHelper::GUARD_WEB): void
    {
        if (Auth::guard($guard)->check()) {
            LogHelper::logout();
        }

        Auth::guard($guard)->logout();

        // Session lama bisa memuat kedua guard sekaligus: session hanya dibuang bila tidak ada guard lain yang aktif.
        $otherActive = collect(array_keys(self::GUARDS))
            ->reject(fn($name) => $name === $guard)
            ->contains(fn($name) => Auth::guard($name)->check());

        if (!$otherActive) {
            $req->session()->invalidate();
        }
        $req->session()->regenerateToken();
    }

    /** URL yang dituju sebelum diminta login, hanya bila berada di area guard ini; selain itu halaman awal guard. */
    private function intendedUrl(Request $req, string $guard): string
    {
        $config = self::GUARDS[$guard];
        $home = route($config['home']);
        $intended = $req->session()->pull('url.intended');

        if (!$intended || !str_starts_with((string) parse_url($intended, PHP_URL_PATH), $config['path'])) {
            return $home;
        }

        return $intended;
    }

    private function throttleKey(Request $req): string
    {
        return 'login|' . Str::lower((string) $req->input('username')) . '|' . $req->ip();
    }
}
