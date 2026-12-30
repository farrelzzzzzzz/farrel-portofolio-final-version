<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class NoIndexPrivate
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if ($request->is('admin', 'admin/*', 'media/*', 'locale/*', 'up')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
