<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\CheckRole;
use App\Http\Middleware\QueryTokenMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        channels: __DIR__ . '/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // API routes uchun login sahifasiga yo'naltirmaslik (bu app API-only)
        // ApplicationBuilder::280 da o'rnatilgan default `route('login')` ni override qilamiz
        \Illuminate\Auth\Middleware\Authenticate::redirectUsing(function ($request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return null; // null = redirect yo'q, faqat AuthenticationException
            }
            return '/login';
        });

        // API so'rovlari uchun middleware (auth:sanctum dan OLDIN ishlaydi)
        $middleware->api(append: [
            SetLocale::class,
            QueryTokenMiddleware::class, // ?token= query param ni Authorization headerga o'giradi
        ]);

        // Yangi middleware'ni ro'yxatdan o'tkazish
        $middleware->alias([
            'check.role' => CheckRole::class,
            'query.token' => QueryTokenMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // API routes uchun login sahifasiga yo'naltirishning o'rniga JSON qaytarish
        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
            }
        });
    })->create();
