<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetFilamentLocale
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Set locale to Russian for Filament admin panel
        if ($request->is('admin*')) {
            app()->setLocale('ru');
        }

        return $next($request);
    }
}

