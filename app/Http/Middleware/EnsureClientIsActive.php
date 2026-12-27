<?php

namespace App\Http\Middleware;

use App\Models\Client;
use Closure;
use Illuminate\Http\Request;

class EnsureClientIsActive
{
    public function handle(Request $request, Closure $next)
    {
        $guard = auth('client');
        $client = $guard->user();

        if (!$client instanceof Client || !$client->is_active) {
            return response()->json([
                'is_status' => false,
                'statusCode' => 403,
                'message' => 'Account is inactive.',
            ], 403);
        }

        $version = $guard->payload()->get('token_version');

        if ((int) $version !== (int) $client->token_version) {
            return response()->json([
                'is_status' => false,
                'statusCode' => 401,
                'message' => 'Session expired. Please login again.',
            ], 401);
        }

        return $next($request);
    }
}
