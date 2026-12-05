<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiSecurityMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    // public function handle(Request $request, Closure $next): Response
    // {
    //     return $next($request);
    // }

    public function handle(Request $request, Closure $next): Response
    {
        $apiKey = $request->header('X-API-KEY');
        // $apiSecret = $request->header('X-API-SECRET');

        if (
            !$apiKey ||
            $apiKey !== config('app.api_key')
            // !$apiSecret ||
            // $apiKey !== config('app.api_key') ||
            // $apiSecret !== config('app.api_secret')
        ) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized API access.',
            ], 401);
        }

        return $next($request);
    }
}
