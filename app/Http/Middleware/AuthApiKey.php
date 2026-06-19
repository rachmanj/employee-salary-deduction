<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $plainKey = $request->header('X-API-Key')
            ?? ($request->bearerToken() ?: null);

        if (! $plainKey) {
            return response()->json([
                'status' => 'error',
                'message' => 'API key required. Send X-API-Key header or Authorization: Bearer token.',
            ], 401);
        }

        $apiKey = ApiKey::findByPlainKey($plainKey);

        if (! $apiKey) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid or expired API key.',
            ], 401);
        }

        $apiKey->update(['last_used_at' => now()]);
        $request->attributes->set('api_key', $apiKey);

        return $next($request);
    }
}
