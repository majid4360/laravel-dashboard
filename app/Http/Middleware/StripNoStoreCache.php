<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StripNoStoreCache
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response->headers->has('Cache-Control')) {
            $directives = array_filter(
                explode(',', $response->headers->get('Cache-Control')),
                fn ($d) => trim($d) !== 'no-store'
            );
            $response->headers->set('Cache-Control', implode(', ', $directives));
        }

        $response->headers->remove('Pragma');

        return $response;
    }
}
