<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Query parametrdan token o'qib, Authorization headeriga qo'yadi.
 * Brauzer orqali to'g'ridan-to'g'ri fayl yuklab olish uchun ishlatiladi.
 */
class QueryTokenMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        // URL da ?token=xxx bo'lsa, uni Authorization headerga qo'shtiring
        if ($request->has('token') && !$request->hasHeader('Authorization')) {
            $request->headers->set('Authorization', 'Bearer ' . $request->query('token'));
        }

        return $next($request);
    }
}
