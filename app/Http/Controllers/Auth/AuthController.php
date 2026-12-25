<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\FunctionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\Auth\AuthService;
use Illuminate\Http\Request;

/** Satu halaman login untuk pengurus UPZ (guard web) dan petugas masjid (guard mosque). */
class AuthController extends Controller
{
    protected $title = 'app.Sign In';
    protected $prefix = 'login';

    public function __construct(private AuthService $service)
    {
        parent::__construct();
    }

    public function index()
    {
        return view('app.auth.login');
    }

    public function auth(LoginRequest $req)
    {
        abort_unless($req->ajax(), 404);

        return $this->service->login($req);
    }

    /** Route logout (web) & mosque.logout: guard mengikuti nama route. */
    public function logout(Request $req)
    {
        $this->service->logout($req, FunctionHelper::guard());

        return redirect()->route('login');
    }
}
