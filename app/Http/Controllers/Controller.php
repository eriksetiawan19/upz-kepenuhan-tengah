<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\View;

/**
 * Base controller. Properti di bawah di-share ke semua view:
 * - $prefix      : kunci entity, juga dipakai sebagai `page` menu aktif (mis. 'user')
 * - $permission  : prefix permission (default = $prefix) → @can("$permission.create")
 * - $route       : nama route entity (default = $prefix)
 * - $module      : grup route (mis. 'user_management'); $routePrefix = "$module.$route"
 * - $web         : ['title', 'page'] untuk layout
 * - $title       : kunci terjemahan (mis. 'app.Users'), diterjemahkan layout saat render —
 *                  jangan panggil __() di constructor (cukup kuncinya).
 */
abstract class Controller
{
    protected $permission;
    protected $route;
    protected $title = '';
    protected $page = null;
    protected $prefix = null;
    protected $module = null;

    public function __construct()
    {
        $this->bootController();
    }

    protected function bootController(): void
    {
        $route = $this->route ?: $this->prefix;

        View::share([
            'permission' => $this->permission ?: $this->prefix,
            'route' => $route,
            'prefix' => $this->prefix,
            'module' => $this->module,
            'routePrefix' => $this->module ? $this->module . '.' . $route : $route,
            'web' => [
                'title' => $this->title,
                'page' => $this->page ?: $this->prefix,
            ],
        ]);
    }
}
