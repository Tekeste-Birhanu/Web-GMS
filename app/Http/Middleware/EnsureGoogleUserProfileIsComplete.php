<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureGoogleUserProfileIsComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if ($user->role !== 'customer') {
            return $next($request);
        }

        if ($user->auth_provider !== 'google') {
            return $next($request);
        }

        if (filled($user->phone) && filled($user->address)) {
            return $next($request);
        }

        if ($request->routeIs('profile.complete.show', 'profile.complete.update', 'logout')) {
            return $next($request);
        }

        return redirect()->route('profile.complete.show');
    }
}
