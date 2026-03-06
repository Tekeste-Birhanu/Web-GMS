<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supportedLocales = config('app.supported_locales', ['en', 'am']);

        $locale = $request->user()?->locale;

        if (! is_string($locale) || ! in_array($locale, $supportedLocales, true)) {
            $sessionLocale = $request->session()->get('locale');
            $locale = is_string($sessionLocale) && in_array($sessionLocale, $supportedLocales, true)
                ? $sessionLocale
                : config('app.locale', 'en');
        }

        app()->setLocale($locale);
        Carbon::setLocale($locale);
        $request->session()->put('locale', $locale);

        return $next($request);
    }
}
