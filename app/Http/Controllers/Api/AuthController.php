<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Log in
     *
     * Exchanges a client's ID and secret (issued by `client:create`) for a
     * fresh Sanctum access token. Unauthenticated — this is how a client
     * obtains its first token without CLI/admin access. Rate-limited by IP
     * to slow down secret guessing.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $client = Client::find($request->validated('client_id'));

        if (! $client
            || ! $client->client_secret
            || ! Hash::check($request->validated('secret'), $client->client_secret)
        ) {
            return response()->json([
                'message' => 'Invalid credentials.',
            ], 401);
        }

        if (! $client->is_active) {
            return response()->json([
                'message' => 'This client account is inactive.',
            ], 403);
        }

        $token = $client->createToken('api-token', $client->tokenAbilities())->plainTextToken;

        return response()->json([
            'token' => $token,
        ]);
    }
}
