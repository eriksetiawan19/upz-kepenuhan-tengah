<?php

namespace App\Helpers;

use App\Models\LogAktivitas;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Pencatatan aktivitas user ke tabel log_aktivitas.
 *
 * Format kolom data per aksi:
 * - INSERT : ['new' => [...]]
 * - UPDATE : ['id' => id, 'old' => [...field berubah], 'new' => [...field berubah]]
 * - DELETE : ['old' => [...]]
 * - EXPORT : bebas (mis. filter)
 * - LOGIN / LOGOUT : [] (perangkat & IP di kolom tersendiri)
 *
 * Log perubahan data bersifat wajib: kegagalan menulis log melempar exception, jadi
 * pemanggil membungkus perubahan + log dalam DB::transaction(). login/logout/export best-effort.
 */
class LogHelper
{
    const INSERT = 'INSERT';
    const UPDATE = 'UPDATE';
    const DELETE = 'DELETE';
    const EXPORT = 'EXPORT';
    const LOGIN = 'LOGIN';
    const LOGOUT = 'LOGOUT';

    const ACTIONS = [self::INSERT, self::UPDATE, self::DELETE, self::EXPORT, self::LOGIN, self::LOGOUT];

    const IGNORED_FIELDS = ['created_at', 'updated_at', 'deleted_at', 'remember_token', 'password', 'password_confirmation', 'current_password'];

    public static function insert(string $description, Model|array $data)
    {
        return self::write(self::INSERT, $description, ['new' => self::toArray($data)]);
    }

    public static function update(string $description, Model|array $old, Model|array $new, $id = null)
    {
        $oldData = self::toArray($old);
        $newData = self::toArray($new);

        $diffOld = [];
        $diffNew = [];
        foreach (array_unique(array_merge(array_keys($oldData), array_keys($newData))) as $key) {
            $before = $oldData[$key] ?? null;
            $after = $newData[$key] ?? null;
            if ($before != $after) {
                $diffOld[$key] = $before;
                $diffNew[$key] = $after;
            }
        }

        if (empty($diffNew) && empty($diffOld)) {
            return null;
        }

        $id ??= $new instanceof Model ? $new->getKey() : ($old instanceof Model ? $old->getKey() : null);

        return self::write(self::UPDATE, $description, ['id' => $id, 'old' => $diffOld, 'new' => $diffNew]);
    }

    public static function delete(string $description, Model|array $data)
    {
        return self::write(self::DELETE, $description, ['old' => self::toArray($data)]);
    }

    public static function export(string $description, array $data = [])
    {
        return self::safe(fn() => self::write(self::EXPORT, $description, $data));
    }

    /** Dipanggil setelah Auth::login() agar pelaku terisi. $guard wajib: route login dipakai kedua guard. */
    public static function login(string $guard)
    {
        return self::safe(fn() => self::write(self::LOGIN, 'Login', [], $guard));
    }

    /** Dipanggil sebelum Auth::logout() agar pelaku masih terisi. */
    public static function logout(string $description = 'Logout')
    {
        return self::safe(fn() => self::write(self::LOGOUT, $description));
    }

    public static function write(string $action, string $description, array $data = [], ?string $guard = null)
    {
        $guard ??= FunctionHelper::guard();
        $userAgent = request()->userAgent();

        // Pelaku sesuai guard area request ini (pengurus atau petugas masjid).
        $actor = auth()->guard($guard)->user();
        $isMasjid = $guard === ConstantsHelper::GUARD_MASJID;

        return LogAktivitas::create([
            'user_id' => $isMasjid ? null : $actor?->id,
            'masjid_id' => $isMasjid ? $actor?->masjid_id : null,
            'petugas_masjid_id' => $isMasjid ? $actor?->id : null,
            'action' => $action,
            'description' => $description,
            'data' => $data,
            'platform' => FunctionHelper::platform($userAgent),
            'device' => self::device($userAgent),
            'browser' => self::browser($userAgent),
            'ip' => request()->ip(),
        ]);
    }

    private static function safe(callable $fn)
    {
        try {
            return $fn();
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    private static function toArray(Model|array $data): array
    {
        $data = $data instanceof Model ? $data->attributesToArray() : $data;

        return collect($data)->except(self::IGNORED_FIELDS)->toArray();
    }

    public static function device(?string $userAgent): string
    {
        $userAgent = (string) $userAgent;

        return match (true) {
            (bool) preg_match('/bot|crawl|spider|slurp/i', $userAgent) => 'Bot',
            (bool) preg_match('/iPad|Tablet|PlayBook|Silk|Android(?!.*Mobile)/i', $userAgent) => 'Tablet',
            (bool) preg_match('/Mobile|iPhone|iPod|Android|BlackBerry|Opera Mini|IEMobile/i', $userAgent) => 'Mobile',
            $userAgent === '' => 'Unknown',
            default => 'Desktop',
        };
    }

    public static function browser(?string $userAgent): string
    {
        $browsers = [
            'Edge' => '/Edg(?:e|A|iOS)?\/([\d.]+)/i',
            'Opera' => '/(?:OPR|Opera)\/([\d.]+)/i',
            'Samsung Internet' => '/SamsungBrowser\/([\d.]+)/i',
            'Firefox' => '/(?:Firefox|FxiOS)\/([\d.]+)/i',
            'Chrome' => '/(?:Chrome|CriOS)\/([\d.]+)/i',
            'Safari' => '/Version\/([\d.]+).*Safari/i',
        ];

        foreach ($browsers as $name => $pattern) {
            if (preg_match($pattern, (string) $userAgent, $match)) {
                return $name . ' ' . $match[1];
            }
        }

        return 'Unknown';
    }
}
