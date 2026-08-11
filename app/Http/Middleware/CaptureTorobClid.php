<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Captures the torob_clid query parameter Torob appends when referring a
 * user (e.g. ?torob_clid=a1b2c3...) and stores it in a 7-day cookie.
 * Checkout code (or the TorobOrderService) reads that cookie and stores it
 * on the Order.torob_clid column so the Order Tracking API can report it.
 */
class CaptureTorobClid
{
    /** Cookie that survives for the Torob 7-day (168h) attribution window. */
    public const COOKIE = 'torob_clid';

    public function handle(Request $request, Closure $next): Response
    {
        $clid = trim((string) $request->query('torob_clid', ''));

        if ($clid !== '' && preg_match('/^[A-Za-z0-9\-_]{8,200}$/', $clid)) {
            Cookie::queue(self::COOKIE, $clid, 60 * 24 * 7);
        }

        return $next($request);
    }
}