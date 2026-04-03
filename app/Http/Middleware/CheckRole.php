<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * So'rovni qayta ishlash.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string  ...$roles  // Dinamik rollar ro'yxati
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        // 1. Foydalanuvchi tizimga kirganmi?
        // 2. Uning roli ruxsat etilgan rollar ro'yxatida bormi?
        if (!$request->user() || !in_array($request->user()->role, $roles)) {
            return response()->json([
                'status' => false,
                'message' => __('messages.unauthorized')
            ], 403);
        }

        return $next($request);
    }
}