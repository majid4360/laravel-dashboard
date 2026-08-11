<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRoleAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return $next($request);
        }

        $user = auth()->user();
        $routeName = $request->route()?->getName();

        if (!$routeName) {
            return $next($request);
        }

        $publicRoutes = ['dashboard', 'profile', 'logout', 'login', 'register', 'password.*', 'verification.*'];

        foreach ($publicRoutes as $public) {
            if (str_starts_with($routeName, str_replace('*', '', $public))) {
                return $next($request);
            }
        }

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        if (!$user->hasAccess($routeName)) {
            abort(403, 'You do not have permission to access this page.');
        }

        return $next($request);
    }
}
