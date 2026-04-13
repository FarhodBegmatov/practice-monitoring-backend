<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        // 1. Foydalanuvchi tizimga kirmagan bo'lsa
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Avtorizatsiya xatosi. Token mavjud emas yoki yaroqsiz.',
            ], 401);
        }

        // 2. Rolni tekshirish (Kichik harflarga o'girib solishtirish xavfsizroq)
        if (!in_array(strtolower($user->role), array_map('strtolower', $roles))) {
            return response()->json([
                'status' => false,
                'message' => 'Sizda ushbu sahifaga kirish huquqi yo\'q.',
                'debug' => [
                    'your_role' => $user->role,
                    'required' => $roles
                ]
            ], 403);
        }

        return $next($request);
    }
}