<?php

use App\Support\ApiErrorResponse;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->is('api', 'api/*') ? null : route('login'),
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api', 'api/*') || $request->expectsJson(),
        );
        $exceptions->respond(ApiErrorResponse::sanitize(...));
        $exceptions->report(function (QueryException $exception): ?bool {
            if (! app()->bound('request') || ! request()->is('api', 'api/*')) {
                return null;
            }

            logger()->error('API database operation failed.', [
                'connection' => $exception->getConnectionName(),
                'sql_state' => $exception->getCode(),
            ]);

            return false;
        });
    })->create();
