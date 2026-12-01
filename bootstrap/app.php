<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'must_change_password' => \App\Http\Middleware\EnsurePasswordIsChanged::class,
            'api_docs_admin' => \App\Http\Middleware\EnsureIsApiDocsAdmin::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\ApplyRememberMeSessionLifetime::class,
        ]);

        // Teks RHK disalin persis dari e-Kinerja BKN dan akan disalin kembali ke sana.
        $middleware->trimStrings(except: [
            'teks_rhk',
            'rhk_atasan_diintervensi',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'status' => false,
                    'message' => 'Unauthenticated.',
                    'data' => null,
                ], 401);
            }
        });

        // Envelope {status, message, data} untuk API kinerja (plan docs/plan/prd-kinerja/09 §1).
        // Sengaja dibatasi ke api/v1/kinerja/* agar respons endpoint API lama tidak berubah.
        $isApiKinerja = fn (Request $request): bool => $request->is('api/v1/kinerja/*');

        // Form Request penugasan (E2) juga memakai envelope yang sama dengan respons 422 lama endpoint ini.
        $exceptions->render(function (ValidationException $e, Request $request) use ($isApiKinerja) {
            if ($isApiKinerja($request) || $request->is('api/v1/penugasan', 'api/v1/penugasan/*')) {
                return response()->json([
                    'status' => false,
                    'message' => 'Validasi gagal',
                    'data' => $e->errors(),
                ], 422);
            }
        });

        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) use ($isApiKinerja) {
            if ($isApiKinerja($request)) {
                return response()->json([
                    'status' => false,
                    'message' => 'Tidak memiliki hak akses',
                    'data' => null,
                ], 403);
            }
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) use ($isApiKinerja) {
            if ($isApiKinerja($request)) {
                return response()->json([
                    'status' => false,
                    'message' => 'Data tidak ditemukan',
                    'data' => null,
                ], 404);
            }
        });
    })->create();
