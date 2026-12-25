<?php

namespace App\Helpers;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class FunctionHelper
{
    /** Nama route datatable dari route prefix modul, mis. user_management.user → datatable.user_management.user */
    public static function routeDatatable(string $routePrefix): string
    {
        return 'datatable.' . $routePrefix;
    }

    /** URL aset aplikasi (public/assets/app) + ?v=waktu ubah file, agar browser tidak memakai versi lama dari cache. */
    public static function appAsset(string $path): string
    {
        $file = public_path($path);

        return asset($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
    }

    /**
     * Guard request ini: route `mosque.*` (area masjid, termasuk login masjid) → mosque, selain itu web.
     * Dipakai layout (user di header, menu, logout) dan LogHelper (pelaku log).
     */
    public static function guard(): string
    {
        return request()->routeIs('mosque.*') ? ConstantsHelper::GUARD_MOSQUE : ConstantsHelper::GUARD_WEB;
    }

    public static function isMosqueArea(): bool
    {
        return self::guard() === ConstantsHelper::GUARD_MOSQUE;
    }

    /** User (pengurus) atau MosqueStaff (petugas masjid) yang sedang login di guard request ini. */
    public static function authUser()
    {
        return auth()->guard(self::guard())->user();
    }

    public static function isDevelopment(): bool
    {
        return !app()->isProduction();
    }

    public static function platform(?string $userAgent): string
    {
        $platforms = [
            'Android' => '/Android/i',
            'iOS' => '/iPhone|iPad|iPod/i',
            'Windows' => '/Windows/i',
            'macOS' => '/Mac OS X|Macintosh/i',
            'Linux' => '/Linux/i',
        ];

        foreach ($platforms as $name => $pattern) {
            if (preg_match($pattern, (string) $userAgent)) {
                return $name;
            }
        }

        return 'Unknown';
    }

    /**
     * Item dropdown aksi baris datatable (markup template: .dropdown-item + ikon Phosphor).
     * Class `edit-data` / `delete-data` ditangkap oleh initSimpleModalCrud / handleEdit / handleDelete.
     */
    public static function renderDropdownMenuItem(string $class = '', string $slot = '', string $attr = '', string $href = 'javascript:;'): string
    {
        $isDelete = Str::contains($class, 'delete-data');
        $isEdit = Str::contains($class, 'edit-data');
        $fullClass = trim('dropdown-item ' . $class . ($isDelete ? ' text-danger' : ''));

        $content = trim($slot);
        if ($content === '') {
            $content = match (true) {
                $isDelete => '<i class="ph-duotone ph-trash"></i>' . e(__('app.Delete')),
                $isEdit => '<i class="ph-duotone ph-pencil-simple"></i>' . e(__('app.Edit')),
                default => 'Menu',
            };
        }

        return '<a href="' . e($href) . '" class="' . e($fullClass) . '"' . ($attr ? ' ' . $attr : '') . '>' . $content . '</a>';
    }

    public static function dropdownDivider(): string
    {
        return '<div class="dropdown-divider"></div>';
    }

    /** Aksi edit + hapus standar sesuai permission <prefix>.edit / <prefix>.delete */
    public static function standardDatatableAction(string $permission): string
    {
        $user = auth()->user();
        $html = '';
        if ($user->can("$permission.edit")) {
            $html .= self::renderDropdownMenuItem('edit-data');
        }
        if ($user->can("$permission.delete")) {
            $html .= self::renderDropdownMenuItem('delete-data');
        }

        return $html;
    }

    /** Nominal uang: "Rp 1.500.000"; desimal hanya bila ada. */
    public static function moneyFormatter($amount): string
    {
        $amount = (float) $amount;
        $decimals = floor($amount) == $amount ? 0 : 2;

        return ($amount < 0 ? '-' : '') . 'Rp ' . number_format(abs($amount), $decimals, ',', '.');
    }

    /** Angka dengan pemisah ribuan Indonesia: 1250.5 → "1.250,5" (desimal maksimal $decimals, nol di belakang dibuang). */
    public static function numberFormatter($number, int $decimals = 2): string
    {
        $formatted = number_format((float) $number, $decimals, ',', '.');

        return $decimals > 0 ? rtrim(rtrim($formatted, '0'), ',') : $formatted;
    }

    public static function dateFormatter($date): ?string
    {
        return empty($date) ? null : Carbon::parse($date)->locale(app()->getLocale())->translatedFormat('d F Y');
    }

    public static function dateTimeFormatter($dateTime): ?string
    {
        return empty($dateTime) ? null : Carbon::parse($dateTime)->locale(app()->getLocale())->translatedFormat('d M Y, H:i');
    }

    /** Inisial nama untuk avatar: "Andi Saputra" → "AS" */
    public static function initials(?string $name): string
    {
        $words = preg_split('/\s+/', trim((string) $name)) ?: [];
        $initials = collect($words)->filter()->take(2)->map(fn($w) => mb_substr($w, 0, 1))->join('');

        return mb_strtoupper($initials ?: '?');
    }

    /* ---------------------------------------------------------------------
     * Komponen form (resources/views/components/form)
     * --------------------------------------------------------------------- */

    /** id elemen dari name: "permissions[]" → "permissions", "address[city]" → "address_city" */
    public static function formId(?string $name): ?string
    {
        if ($name === null || $name === '') {
            return null;
        }

        return trim(str_replace(['[]', '[', ']'], ['', '_', ''], $name), '_');
    }

    /** Opsi kode negara x-form-phone: [iso, name (terjemahan), dial, flag (emoji)]. */
    public static function phoneCountries(): array
    {
        return array_map(fn($c) => [
            'iso' => $c[0],
            'name' => __('app.' . $c[1]),
            'dial' => $c[2],
            // Emoji bendera dari kode ISO (regional indicator symbol).
            'flag' => implode('', array_map(fn($char) => mb_chr(0x1F1E6 + ord($char) - ord('A')), str_split($c[0]))),
        ], ConstantsHelper::PHONE_COUNTRIES);
    }

    /**
     * id elemen komponen master reusable (resources/views/components/data), mis. prefix "employment_type":
     * modal_employment_type, form_employment_type, button_add_employment_type.
     */
    public static function masterIds(string $prefix): array
    {
        return [
            'modal' => 'modal_' . $prefix,
            'form' => 'form_' . $prefix,
            'button_add' => 'button_add_' . $prefix,
        ];
    }

    /**
     * id tombol "Add New Data" untuk prop addButton x-form-select2-ajax; null bila user tidak punya
     * permission "<permission>.create" (tombol tidak ditampilkan).
     */
    public static function masterAddButton(string $prefix, ?string $permission = null): ?string
    {
        return auth()->user()?->can(($permission ?? $prefix) . '.create') ? self::masterIds($prefix)['button_add'] : null;
    }

    /**
     * Normalisasi opsi select/radio/checkbox jadi [value => text].
     * Terima: ['a' => 'A'], ['A', 'B'] (value = teks), [['id' => 1, 'text' => 'A']], koleksi objek {id, text}.
     */
    public static function formOptions(iterable $options): array
    {
        $options = $options instanceof \Illuminate\Support\Collection ? $options->all() : (array) $options;
        $isList = array_is_list($options);
        $result = [];

        foreach ($options as $key => $item) {
            if (is_array($item) && array_key_exists('id', $item)) {
                $result[$item['id']] = $item['text'] ?? $item['id'];
            } elseif (is_object($item) && isset($item->id)) {
                $result[$item->id] = $item->text ?? $item->id;
            } else {
                $result[$isList ? $item : $key] = $item;
            }
        }

        return $result;
    }

    /** Apakah $key termasuk nilai terpilih ($selected boleh skalar atau array). */
    public static function formSelected($selected, $key): bool
    {
        if ($selected === null || $selected === '') {
            return false;
        }

        return in_array((string) $key, array_map('strval', (array) $selected), true);
    }
}
