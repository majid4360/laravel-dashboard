<?php

namespace App\Http\Middleware;

use App\Models\CacheSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CacheApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = CacheSetting::getValue('api_token', '');

        if ($token === '') {
            return response()->json(['error' => 'Cache API is not configured.'], 503);
        }

        $provided = $request->bearerToken();

        if (!$provided || !hash_equals($token, $provided)) {
            return response()->json(['error' => 'Unauthorized.'], 401);
        }

        return $next($request);
    }
}
