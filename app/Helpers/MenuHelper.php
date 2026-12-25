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
 * `heading` & `label` = kunci lang/id/app.php, diterjemahkan saat appMenu() dipanggil.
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
                'heading' => 'Master Data',
                'items' => [
                    ['page' => 'mosque', 'label' => 'Mosques', 'icon' => 'ph-duotone ph-mosque', 'route' => 'master.mosque.index', 'permission' => 'mosque.view'],
                    ['page' => 'mosque_staff', 'label' => 'Mosque Staff', 'icon' => 'ph-duotone ph-identification-badge', 'route' => 'master.mosque_staff.index', 'permission' => 'mosque_staff.view'],
                ],
            ],
            [
                'heading' => 'User Management',
                'items' => [
                    ['page' => 'user', 'label' => 'User', 'icon' => 'ph-duotone ph-users-three', 'route' => 'user_management.user.index', 'permission' => 'user.view'],
                    ['page' => 'role', 'label' => 'Roles & Permissions', 'icon' => 'ph-duotone ph-shield-check', 'route' => 'user_management.role.index', 'permission' => 'role.view'],
                    ['page' => 'activity_log', 'label' => 'Activity Log', 'icon' => 'ph-duotone ph-clock-counter-clockwise', 'route' => 'user_management.activity_log.index', 'permission' => 'activity_log.view'],
                ],
            ],
        ];
    }

    /** Menu petugas masjid (guard mosque), tanpa permission. */
    public static function mosqueDefinition(): array
    {
        return [
            [
                'heading' => null,
                'items' => [
                    ['page' => 'mosque_dashboard', 'label' => 'Dashboard', 'icon' => 'ph-duotone ph-squares-four', 'route' => 'mosque.dashboard.index'],
                    ['page' => 'mosque_profile', 'label' => 'Mosque Profile', 'icon' => 'ph-duotone ph-mosque', 'route' => 'mosque.profile.index'],
                ],
            ],
        ];
    }

    private static function definitionFor(string $guard): array
    {
        return $guard === ConstantsHelper::GUARD_MOSQUE ? self::mosqueDefinition() : self::definition();
    }

    /** Ikon halaman di luar menu sidebar (page => kelas ikon Phosphor). */
    private const PAGE_ICONS = [
        'profile' => 'ph-duotone ph-user-circle',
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
                        $items[] = ['label' => __('app.' . $item['label']), 'icon' => $item['icon'], 'children' => $children];
                    }
                    continue;
                }

                if ($resolved = self::resolve($item, $user)) {
                    $items[] = $resolved;
                }
            }

            if ($items) {
                $menu[] = ['heading' => $group['heading'] ? __('app.' . $group['heading']) : null, 'items' => $items];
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
            'label' => __('app.' . $item['label']),
            'icon' => $item['icon'] ?? null,
            'href' => route($item['route'], $item['params'] ?? []),
            'badge' => $item['badge'] ?? null,
        ], fn($v) => $v !== null);
    }
}
