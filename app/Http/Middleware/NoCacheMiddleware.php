<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NoCacheMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Prevent caching of responses
        $response->headers->set('Cache-Control', 'no-cache, no-store, must-revalidate', true);
        $response->headers->set('Pragma', 'no-cache', true);
        $response->headers->set('Expires', '0', true);

        return $response;
    }
}
