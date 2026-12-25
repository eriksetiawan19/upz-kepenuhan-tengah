<?php

namespace App\Helpers;

class ConstantsHelper
{
    /* Pesan response CRUD umum, dipakai lewat ResponseHelper. */
    const MSG_SUCCESS_ADD = 'Berhasil menambahkan data';
    const MSG_SUCCESS_EDIT = 'Berhasil memperbarui data';
    const MSG_SUCCESS_DELETE = 'Berhasil menghapus data';
    const MSG_SUCCESS_PROCESS = 'Berhasil memproses data';
    const MSG_SUCCESS_FIND = 'Data ditemukan';
    const MSG_SUCCESS_SAVE = 'Berhasil menyimpan data';

    const MSG_FAILED_ADD = 'Gagal menambahkan data';
    const MSG_FAILED_EDIT = 'Gagal memperbarui data';
    const MSG_FAILED_DELETE = 'Gagal menghapus data';
    const MSG_FAILED_PROCESS = 'Gagal memproses data';
    const MSG_FAILED_FIND = 'Data tidak ditemukan';
    const MSG_FAILED_SAVE = 'Gagal menyimpan data';
    const MSG_ERROR = 'Terjadi kesalahan';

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

    /** Status aktif [nilai => label], untuk opsi select/filter. */
    const STATUS_ACTIVE = [
        '1' => 'Aktif',
        '0' => 'Nonaktif',
    ];

    const PASSWORD_MIN = 8;

    /*
     * Nomor HP (x-form-phone): disimpan utuh format E.164, mis. +6281234567890.
     * [ISO, nama negara, kode telepon]. Kode telepon dibuat unik (US & Kanada sama-sama
     * +1 → satu baris) supaya nomor tersimpan selalu bisa dipecah balik ke satu pilihan saat edit.
     */
    const PHONE_DEFAULT_DIAL_CODE = '62';
    const PHONE_COUNTRIES = [
        ['ID', 'Indonesia', '62'],
        ['MY', 'Malaysia', '60'],
        ['SG', 'Singapura', '65'],
        ['TH', 'Thailand', '66'],
        ['PH', 'Filipina', '63'],
        ['VN', 'Vietnam', '84'],
        ['BN', 'Brunei', '673'],
        ['KH', 'Kamboja', '855'],
        ['LA', 'Laos', '856'],
        ['MM', 'Myanmar', '95'],
        ['TL', 'Timor Leste', '670'],
        ['CN', 'Tiongkok', '86'],
        ['HK', 'Hong Kong', '852'],
        ['TW', 'Taiwan', '886'],
        ['JP', 'Jepang', '81'],
        ['KR', 'Korea Selatan', '82'],
        ['IN', 'India', '91'],
        ['PK', 'Pakistan', '92'],
        ['BD', 'Bangladesh', '880'],
        ['LK', 'Sri Lanka', '94'],
        ['AE', 'Uni Emirat Arab', '971'],
        ['SA', 'Arab Saudi', '966'],
        ['QA', 'Qatar', '974'],
        ['KW', 'Kuwait', '965'],
        ['TR', 'Turki', '90'],
        ['AU', 'Australia', '61'],
        ['NZ', 'Selandia Baru', '64'],
        ['US', 'Amerika Serikat / Kanada', '1'],
        ['MX', 'Meksiko', '52'],
        ['BR', 'Brasil', '55'],
        ['GB', 'Inggris', '44'],
        ['DE', 'Jerman', '49'],
        ['FR', 'Prancis', '33'],
        ['NL', 'Belanda', '31'],
        ['IT', 'Italia', '39'],
        ['ES', 'Spanyol', '34'],
        ['RU', 'Rusia', '7'],
        ['ZA', 'Afrika Selatan', '27'],
        ['EG', 'Mesir', '20'],
        ['NG', 'Nigeria', '234'],
    ];
    /** E.164: '+' lalu kode negara (tidak diawali 0), total 7–15 digit. */
    const PHONE_REGEX = '/^\+[1-9][0-9]{6,14}$/';

    /** Titik tengah [latitude, longitude] & zoom awal peta: sekitar Kota Tengah, Kec. Kepenuhan, Rokan Hulu. */
    const MAP_CENTER = [1.0846, 100.545];
    const MAP_ZOOM = 13;
}
