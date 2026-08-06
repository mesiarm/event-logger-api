<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class RateLimitClientRequests
{
    /**
     * Reject requests from inactive clients, then enforce a per-client
     * requests-per-minute limit for the rest.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $client = $request->user();

        if (! $client || ! $client->is_active) {
            return response()->json([
                'message' => 'This client account is inactive.',
            ], 403);
        }

        $key = 'client-rate-limit:'.$client->id;
        $maxAttempts = (int) config('events.rate_limit_per_minute');

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            return response()->json([
                'message' => 'Too many requests. Please slow down.',
            ], 429)->header('Retry-After', RateLimiter::availableIn($key));
        }

        RateLimiter::hit($key, decaySeconds: 60);

        return $next($request);
    }
}
