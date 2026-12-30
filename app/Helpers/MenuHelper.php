<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Route;

/**
 * Sumber tunggal menu sidebar, per guard.
 *
 * appMenu() menghasilkan array berformat window.APP_MENU milik template
 * (dirender oleh public/assets/js/scripts.bundle.js):
 *   [ { heading, items: [ { page, label, icon, href } | { label, icon, children: [...] } ] } ]
 *
 * Item tanpa izin (`permission`, hanya guard web) atau dengan route yang belum terdaftar disembunyikan,
 * grup/accordion yang kosong ikut disembunyikan.
 * `page` dicocokkan dengan $web['page'] (<body data-app-page>), biasanya = $prefix controller.
 */
class MenuHelper
{
    /** Menu pengurus UPZ (guard web), disaring permission. */
    public static function definition(): array
    {
        return [
            [
                'heading' => null,
                'items' => [
                    ['page' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'ph-duotone ph-squares-four', 'route' => 'dashboard.index'],
                ],
            ],
            [
                'heading' => 'Data Master',
                'items' => [
                    ['page' => 'masjid', 'label' => 'Masjid', 'icon' => 'ph-duotone ph-mosque', 'route' => 'master.masjid.index', 'permission' => 'masjid.view'],
                    ['page' => 'petugas_masjid', 'label' => 'Petugas Masjid', 'icon' => 'ph-duotone ph-identification-badge', 'route' => 'master.petugas_masjid.index', 'permission' => 'petugas_masjid.view'],
                ],
            ],
            [
                'heading' => 'Penerimaan Zakat',
                'items' => [
                    ['page' => 'periode', 'label' => 'Periode', 'icon' => 'ph-duotone ph-calendar-dots', 'route' => 'zakat_fitrah.periode.index', 'permission' => 'periode.view'],
                    ['page' => 'pelaporan', 'label' => 'Pelaporan Zakat', 'icon' => 'ph-duotone ph-hand-coins', 'route' => 'zakat_fitrah.pelaporan.index', 'permission' => 'pelaporan.view'],
                    ['page' => 'pembagian', 'label' => 'Pembagian Asnaf', 'icon' => 'ph-duotone ph-chart-pie-slice', 'route' => 'zakat_fitrah.pembagian.index', 'permission' => 'pembagian.view'],
                ],
            ],
            [
                'heading' => 'Pengguna',
                'items' => [
                    ['page' => 'user', 'label' => 'User', 'icon' => 'ph-duotone ph-users-three', 'route' => 'pengguna.user.index', 'permission' => 'user.view'],
                    ['page' => 'role', 'label' => 'Role & Hak Akses', 'icon' => 'ph-duotone ph-shield-check', 'route' => 'pengguna.role.index', 'permission' => 'role.view'],
                    ['page' => 'log_aktivitas', 'label' => 'Log Aktivitas', 'icon' => 'ph-duotone ph-clock-counter-clockwise', 'route' => 'pengguna.log_aktivitas.index', 'permission' => 'log_aktivitas.view'],
                ],
            ],
        ];
    }

    /** Menu petugas masjid (guard masjid), tanpa permission. */
    public static function masjidDefinition(): array
    {
        return [
            [
                'heading' => null,
                'items' => [
                    ['page' => 'masjid_dashboard', 'label' => 'Dashboard', 'icon' => 'ph-duotone ph-squares-four', 'route' => 'masjid.dashboard.index'],
                    ['page' => 'pelaporan', 'label' => 'Pelaporan Zakat', 'icon' => 'ph-duotone ph-hand-coins', 'route' => 'masjid.pelaporan.index'],
                    ['page' => 'pembagian', 'label' => 'Pembagian Zakat', 'icon' => 'ph-duotone ph-chart-pie-slice', 'route' => 'masjid.pembagian.index'],
                    ['page' => 'petugas_masjid', 'label' => 'Petugas Masjid', 'icon' => 'ph-duotone ph-identification-badge', 'route' => 'masjid.petugas.index'],
                ],
            ],
        ];
    }

    private static function definitionFor(string $guard): array
    {
        return $guard === ConstantsHelper::GUARD_MASJID ? self::masjidDefinition() : self::definition();
    }

    /** Ikon halaman di luar menu sidebar (page => kelas ikon Phosphor). */
    private const PAGE_ICONS = [
        'profil' => 'ph-duotone ph-user-circle',
        'masjid_profil' => 'ph-duotone ph-user-circle',
    ];

    const DEFAULT_PAGE_ICON = 'ph-duotone ph-squares-four';

    /** Ikon judul halaman di top bar: ikon item menu dengan `page` yang sama, atau PAGE_ICONS. */
    public static function pageIcon(?string $page): string
    {
        foreach (self::definitionFor(FunctionHelper::guard()) as $group) {
            foreach ($group['items'] as $item) {
                foreach ($item['children'] ?? [$item] as $menu) {
                    if (($menu['page'] ?? null) === $page && !empty($menu['icon'])) {
                        return $menu['icon'];
                    }
                }
            }
        }

        return self::PAGE_ICONS[$page] ?? self::DEFAULT_PAGE_ICON;
    }

    public static function appMenu(): array
    {
        $guard = FunctionHelper::guard();
        // Permission hanya berlaku untuk pengurus; menu masjid tidak memakai `permission`.
        $user = $guard === ConstantsHelper::GUARD_WEB ? auth()->guard($guard)->user() : null;
        $menu = [];

        foreach (self::definitionFor($guard) as $group) {
            $items = [];
            foreach ($group['items'] as $item) {
                if (isset($item['children'])) {
                    $children = array_values(array_filter(array_map(fn($child) => self::resolve($child, $user), $item['children'])));
                    if ($children) {
                        $items[] = ['label' => $item['label'], 'icon' => $item['icon'], 'children' => $children];
                    }
                    continue;
                }

                if ($resolved = self::resolve($item, $user)) {
                    $items[] = $resolved;
                }
            }

            if ($items) {
                $menu[] = ['heading' => $group['heading'], 'items' => $items];
            }
        }

        return $menu;
    }

    private static function resolve(array $item, $user): ?array
    {
        if (empty($item['route']) || !Route::has($item['route'])) {
            return null;
        }
        if (!empty($item['permission']) && !$user?->can($item['permission'])) {
            return null;
        }

        return array_filter([
            'page' => $item['page'],
            'label' => $item['label'],
            'icon' => $item['icon'] ?? null,
            'href' => route($item['route'], $item['params'] ?? []),
            'badge' => $item['badge'] ?? null,
        ], fn($v) => $v !== null);
    }
}
