<?php

namespace App\Http\Middleware;

use App\Services\Torob\TorobAuthException;
use App\Services\Torob\TorobTokenService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TorobJwtAuth
{
    public function __construct(private readonly TorobTokenService $tokens)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) $request->header('X-Torob-Token', '');

        if ($token === '') {
            return response()->json(['error' => 'X-Torob-Token header is required'], 401);
        }

        $version = (string) $request->header('X-Torob-Token-Version', '1');
        if ($version !== '1') {
            return response()->json(['error' => 'Unsupported token version'], 401);
        }

        try {
            // aud must match the Host header exactly (port included).
            $payload = $this->tokens->verify($token, $request->getHost());
        } catch (TorobAuthException $e) {
            return response()->json(['error' => 'Authentication failed. '.$e->getMessage()], 401);
        }

        $request->attributes->set('torob_jwt_payload', $payload);

        return $next($request);
    }
}