<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class RateLimitApi
{
    public function handle(Request $request, Closure $next)
    {
        $key = 'api_rate_' . $request->ip();
        $max = 100; // max requests per minute
        $ttl = 60;

        $count = Cache::get($key, 0);
        if ($count >= $max) {
            return response()->json([
                'error' => 'Rate limit exceeded',
                'limit' => $max,
                'reset' => now()->addSeconds($ttl)->toIso8601String()
            ], Response::HTTP_TOO_MANY_REQUESTS);
        }
        Cache::put($key, $count + 1, $ttl);
        return $next($request);
    }
}
