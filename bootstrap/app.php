<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: '',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('cache:tick')->everyMinute();
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role.access' => \App\Http\Middleware\CheckRoleAccess::class,
            'cache.api' => \App\Http\Middleware\CacheApiToken::class,
            'torob.jwt' => \App\Http\Middleware\TorobJwtAuth::class,
            'torob.capture' => \App\Http\Middleware\CaptureTorobClid::class,
            'phone.verified' => \App\Http\Middleware\EnsurePhoneVerified::class,
        ]);
        $middleware->web(append: [
            \App\Http\Middleware\HandleSeoRedirects::class,
        ]);
        $middleware->append(\App\Http\Middleware\StripNoStoreCache::class);
        $middleware->validateCsrfTokens(except: [
            'upload-editor-image',
            'push/subscribe',
            'push/unsubscribe',
            'push/preferences',
            'push/events',
            'pwa/install',
            'pwa/usage',
            'pwa/sync',
            'api/cache/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, \Illuminate\Http\Request $request) {
            if ($request->isMethod('GET') && !$request->is('admin/*', 'livewire/*', 'push/*', 'pwa/*', 'api/*')) {
                try {
                    \App\Models\Seo404Log::record(
                        $request->getRequestUri(),
                        $request->headers->get('referer'),
                        $request->ip(),
                        $request->userAgent(),
                    );
                } catch (\Throwable $ignored) {
                }
            }
            return null;
        });

        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, \Illuminate\Http\Request $request) {
            if ($request->header('X-Livewire') || $request->is('livewire/update') || $request->is('livewire/upload-file')) {
                return redirect()->guest(route('login'));
            }
            return null;
        });
    })->create();
