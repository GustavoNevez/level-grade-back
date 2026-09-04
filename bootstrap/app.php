<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->api(append: [
            \App\Http\Middleware\ForceJsonResponse::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->report(function (\Throwable $e) {
            if ($e instanceof \Illuminate\Validation\ValidationException) {
                return false;
            }
            if ($e instanceof \Illuminate\Auth\AuthenticationException) {
                return false;
            }
            if ($e instanceof \Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {
                return false;
            }
            if ($e instanceof \Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException) {
                return false;
            }

            try {
                $user = auth()->user();
                \Illuminate\Support\Facades\Log::error('[LevelGrade] ' . get_class($e), [
                    'message'   => $e->getMessage(),
                    'file'      => $e->getFile() . ':' . $e->getLine(),
                    'url'       => request()->fullUrl(),
                    'method'    => request()->method(),
                    'user_id'   => $user?->id,
                    'role'      => $user?->role,
                    'school_id' => $user?->school_id,
                ]);
            } catch (\Throwable) {
                // Never let the reporter throw.
            }

            return false;
        });
    })->create();
