<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Header'dan 'Accept-Language'ni olamiz (masalan: 'uz', 'ru', 'en')
        // Agar header yuborilmasa, config/app.php dagi default tilni oladi ('en')
        $locale = $request->header('Accept-Language', config('app.locale'));

        // 2. Faqat biz ruxsat bergan tillar bo'lishini tekshiramiz
        $availableLocales = ['uz', 'ru', 'en'];

        if (in_array($locale, $availableLocales)) {
            App::setLocale($locale);
        } else {
            App::setLocale(config('app.locale'));
        }

        return $next($request);
    }
}