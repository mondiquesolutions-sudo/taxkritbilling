<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiTokenParserMiddleware
{
    /**
     * Handle an incoming request.
     * Automatically bind ?token=... or ?bearer_token=... into Authorization header for API requests.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('api/*')) {
            if (!$request->hasHeader('Authorization')) {
                $token = $request->query('token') ?: $request->query('bearer_token');
                if ($token) {
                    $request->headers->set('Authorization', 'Bearer ' . $token);
                }
            }
        }

        return $next($request);
    }
}
