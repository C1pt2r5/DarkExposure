<?php

namespace App\Http\Middleware;

use App\Models\Team;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiKey
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $apiKey = $request->header('X-API-KEY');

        if (!$apiKey) {
            return response()->json(['error' => 'No API key provided.'], 401);
        }

        $team = Team::where('api_key', $apiKey)->first();

        if (!$team) {
            return response()->json(['error' => 'Invalid API key.'], 401);
        }

        if ($team->api_usage >= $team->api_limit) {
            return response()->json(['error' => 'API quota exceeded.'], 429);
        }

        // Increment usage
        $team->increment('api_usage');

        // Share the team object with the request
        $request->attributes->set('team', $team);

        return $next($request);
    }
}
