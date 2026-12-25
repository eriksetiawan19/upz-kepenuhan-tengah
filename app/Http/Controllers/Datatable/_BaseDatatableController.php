<?php

namespace App\Http\Controllers\Datatable;

use App\Helpers\FunctionHelper;
use App\Http\Controllers\Controller;

/** Endpoint datatable hanya untuk AJAX (kecuali saat development, agar mudah di-debug). */
class _BaseDatatableController extends Controller
{
    public function __construct()
    {
        abort_unless(request()->ajax() || FunctionHelper::isDevelopment(), 403);
        parent::__construct();
    }
}
