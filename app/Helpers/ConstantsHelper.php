<?php

namespace App\Helpers;

class ConstantsHelper
{
    /* Kunci terjemahan lang/id/message.php; ResponseHelper menerjemahkannya saat membalas. */
    const MSG_SUCCESS_ADD = 'message.crud.success.add';
    const MSG_SUCCESS_EDIT = 'message.crud.success.edit';
    const MSG_SUCCESS_DELETE = 'message.crud.success.delete';
    const MSG_SUCCESS_PROCESS = 'message.crud.success.process';
    const MSG_SUCCESS_FIND = 'message.crud.success.find';
    const MSG_SUCCESS_SAVE = 'message.crud.success.save';

    const MSG_FAILED_ADD = 'message.crud.failed.add';
    const MSG_FAILED_EDIT = 'message.crud.failed.edit';
    const MSG_FAILED_DELETE = 'message.crud.failed.delete';
    const MSG_FAILED_PROCESS = 'message.crud.failed.process';
    const MSG_FAILED_FIND = 'message.crud.failed.find';
    const MSG_FAILED_SAVE = 'message.crud.failed.save';
    const MSG_ERROR = 'message.error.general';

    const VIEW_USER_FOLDER = 'app.user.';
    const VIEW_MOSQUE_FOLDER = 'app.mosque.';

    /** Role statis: memegang semua permission, tidak bisa diedit/dihapus. */
    const ROLE_ROOT = 'Root';

    const STATIC_ROLE = [self::ROLE_ROOT];

    /** Role awal hasil seeder (bisa diubah/dihapus lewat UI, kecuali Root). */
    const ROLE_ADMIN = 'Admin UPZ';
    const ROLE_OPERATOR = 'Operator';

    /**
     * Guard autentikasi. `web` = pengurus UPZ (RBAC Spatie), `mosque` = petugas masjid (tanpa RBAC).
     * Route guard mosque bernama `mosque.*` (lihat FunctionHelper::guard()).
     */
    const GUARD_WEB = 'web';
    const GUARD_MOSQUE = 'mosque';

    /** Status aktif user; label = kunci lang/id/app.php, pakai statusActiveOptions() untuk teks terjemahan. */
    const STATUS_ACTIVE = [
        '1' => 'Active',
        '0' => 'Inactive',
    ];

    const PASSWORD_MIN = 8;

    /*
     * Nomor HP (x-form-phone): disimpan utuh format E.164, mis. +6281234567890.
     * [ISO, nama negara = kunci lang/id/app.php, kode telepon]. Kode telepon dibuat unik (US & Kanada sama-sama
     * +1 → satu baris) supaya nomor tersimpan selalu bisa dipecah balik ke satu pilihan saat edit.
     */
    const PHONE_DEFAULT_DIAL_CODE = '62';
    const PHONE_COUNTRIES = [
        ['ID', 'Indonesia', '62'],
        ['MY', 'Malaysia', '60'],
        ['SG', 'Singapore', '65'],
        ['TH', 'Thailand', '66'],
        ['PH', 'Philippines', '63'],
        ['VN', 'Vietnam', '84'],
        ['BN', 'Brunei', '673'],
        ['KH', 'Cambodia', '855'],
        ['LA', 'Laos', '856'],
        ['MM', 'Myanmar', '95'],
        ['TL', 'Timor-Leste', '670'],
        ['CN', 'China', '86'],
        ['HK', 'Hong Kong', '852'],
        ['TW', 'Taiwan', '886'],
        ['JP', 'Japan', '81'],
        ['KR', 'South Korea', '82'],
        ['IN', 'India', '91'],
        ['PK', 'Pakistan', '92'],
        ['BD', 'Bangladesh', '880'],
        ['LK', 'Sri Lanka', '94'],
        ['AE', 'United Arab Emirates', '971'],
        ['SA', 'Saudi Arabia', '966'],
        ['QA', 'Qatar', '974'],
        ['KW', 'Kuwait', '965'],
        ['TR', 'Turkey', '90'],
        ['AU', 'Australia', '61'],
        ['NZ', 'New Zealand', '64'],
        ['US', 'United States / Canada', '1'],
        ['MX', 'Mexico', '52'],
        ['BR', 'Brazil', '55'],
        ['GB', 'United Kingdom', '44'],
        ['DE', 'Germany', '49'],
        ['FR', 'France', '33'],
        ['NL', 'Netherlands', '31'],
        ['IT', 'Italy', '39'],
        ['ES', 'Spain', '34'],
        ['RU', 'Russia', '7'],
        ['ZA', 'South Africa', '27'],
        ['EG', 'Egypt', '20'],
        ['NG', 'Nigeria', '234'],
    ];
    /** E.164: '+' lalu kode negara (tidak diawali 0), total 7–15 digit. */
    const PHONE_REGEX = '/^\+[1-9][0-9]{6,14}$/';

    /** Titik tengah [latitude, longitude] & zoom awal peta: sekitar Kota Tengah, Kec. Kepenuhan, Rokan Hulu. */
    const MAP_CENTER = [1.0846, 100.545];
    const MAP_ZOOM = 13;

    /** STATUS_ACTIVE dengan label sesuai bahasa aktif, untuk opsi select/filter. */
    public static function statusActiveOptions(): array
    {
        return self::options(self::STATUS_ACTIVE);
    }

    /** Konstanta opsi [nilai => kunci app.php] menjadi [nilai => teks sesuai bahasa aktif]. */
    public static function options(array $options): array
    {
        return array_map(fn($label) => __('app.' . $label), $options);
    }

    /** Label terjemahan satu nilai opsi; null bila nilai kosong/tidak dikenal. */
    public static function optionLabel(array $options, ?string $value): ?string
    {
        return $value !== null && isset($options[$value]) ? __('app.' . $options[$value]) : null;
    }
}
