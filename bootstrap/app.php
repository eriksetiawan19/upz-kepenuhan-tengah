<?php

use App\Exceptions\AppException;
use App\Helpers\ResponseHelper;
use App\Http\Middleware\DecodePayload;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\PreventBackHistory;
use App\Http\Middleware\RedirectIfAuthenticated;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            DecodePayload::class,
        ]);
        $middleware->alias([
            'guest' => RedirectIfAuthenticated::class,
            'active' => EnsureUserIsActive::class,
            'preventBackHistory' => PreventBackHistory::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
        $middleware->redirectGuestsTo(fn() => route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn(Request $request) => $request->expectsJson(),
        );

        // Error domain bukan bug: tidak perlu masuk log.
        $exceptions->dontReport([AppException::class]);

        // Error domain → pesan langsung ke user dengan status dari exception.
        $exceptions->render(function (AppException $e, Request $request) {
            if ($request->expectsJson()) {
                return ResponseHelper::errorResponse($e->getMessage(), null, null, $e->status());
            }
            abort($e->status(), $e->getMessage());
        });

        // Tanpa permission → 403.
        $exceptions->render(function (UnauthorizedException $e, Request $request) {
            $message = 'Anda tidak memiliki akses ke halaman/aksi ini.';
            if ($request->expectsJson()) {
                return ResponseHelper::errorResponse($message, null, null, 403);
            }
            abort(403, $message);
        });
    })->create();
