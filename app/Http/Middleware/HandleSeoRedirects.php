<?php

namespace App\Http\Middleware;

use App\Models\SeoRedirect;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HandleSeoRedirects
{
    public function handle(Request $request, Closure $next): Response
    {
        $path = '/' . ltrim($request->path(), '/');

        // Normalize trailing slash
        if ($path !== '/' && str_ends_with($path, '/')) {
            $trimmed = rtrim($path, '/');
            return redirect($trimmed, 301);
        }

        $redirect = SeoRedirect::where('old_url', $path)
            ->where('is_active', true)
            ->first();

        if ($redirect) {
            $redirect->hit();

            if ($redirect->status_code === '410') {
                abort(410);
            }
            if ($redirect->status_code === '451') {
                abort(451);
            }

            return redirect($redirect->new_url, (int) $redirect->status_code);
        }

        return $next($request);
    }
}
