<?php

namespace App\Http\Controllers;

use App\Helpers\ConstantsHelper;
use App\Helpers\FunctionHelper;
use App\Helpers\ResponseHelper;
use App\Helpers\SecurityHelper;
use App\Models\Mosque;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

/**
 * Endpoint select2 server-side, dipanggil select2AjaxInit (GET + d_payload).
 * Request: term, page, atau id (array id ter-encode untuk mengisi nilai terpilih saat edit).
 * Response: paginator { data: [{id, text}], current_page, last_page }, id ter-encode deterministik
 * (encode($id, false)) agar select2 multiple mengenali opsi yang sudah terpilih.
 */
class Select2Controller extends Controller
{
    private const PER_PAGE = 20;

    public function __construct()
    {
        abort_unless(request()->ajax() || FunctionHelper::isDevelopment(), 403);
        parent::__construct();
    }

    public function role(Request $request)
    {
        $query = Role::query()->select('id', 'name as text')->orderBy('name');
        if (!auth()->user()->isRoot()) {
            $query->whereNotIn('name', ConstantsHelper::STATIC_ROLE);
        }

        return $this->paginate($request, $query, 'name');
    }

    public function user(Request $request)
    {
        $query = User::query()->select('id', 'name as text')->orderBy('name');
        if (!auth()->user()->isRoot()) {
            $query->whereDoesntHave('roles', fn($q) => $q->whereIn('name', ConstantsHelper::STATIC_ROLE));
        }

        return $this->paginate($request, $query, ['name', 'username']);
    }

    public function mosque(Request $request)
    {
        return $this->paginate($request, Mosque::query()->select('id', 'name as text')->orderBy('name'), 'name');
    }

    /** $text: pembentuk teks opsi dari baris; default kolom `text`. */
    private function paginate(Request $request, Builder $query, string|array $searchColumns, ?callable $text = null)
    {
        if ($request->filled('id')) {
            $ids = collect((array) $request->input('id'))->map(fn($id) => SecurityHelper::decode($id))->filter()->all();
            $query->whereKey($ids);
        } elseif ($term = trim((string) $request->input('term'))) {
            $query->where(function ($q) use ($searchColumns, $term) {
                foreach ((array) $searchColumns as $column) {
                    $q->orWhere($column, 'like', "%$term%");
                }
            });
        }

        $page = $query->paginate(self::PER_PAGE, ['*'], 'page', (int) $request->input('page', 1));
        $page->getCollection()->transform(fn($row) => ['id' => SecurityHelper::encode($row->id, false), 'text' => $text ? $text($row) : $row->text]);

        return ResponseHelper::successResponse(null, $page);
    }
}
