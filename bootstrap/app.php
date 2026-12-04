<?php

use App\Exceptions\CategoryNotFoundException;
use App\Exceptions\IdempotencyKeyReusedException;
use App\Exceptions\MediaLimitExceededException;
use App\Exceptions\MediaNotFoundException;
use App\Exceptions\MissingIdempotencyKeyException;
use App\Exceptions\ServiceLockedException;
use App\Exceptions\ServiceNotFoundException;
use App\Http\Middleware\IdempotencyKeyMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'idempotent' => IdempotencyKeyMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(fn (MissingIdempotencyKeyException|CategoryNotFoundException|ServiceNotFoundException|MediaNotFoundException|ServiceLockedException|IdempotencyKeyReusedException|MediaLimitExceededException $e): JsonResponse => response()->json([
            'message' => $e->getMessage(),
        ], $e->getCode()));
    })->create();
