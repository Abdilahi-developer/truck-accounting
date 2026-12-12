<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Persists the user's light/dark choice in a long-lived cookie so the
 * server-rendered <html> tag can carry the correct `dark` class on first paint.
 * The actual toggle is driven client-side by window.toggleTheme().
 */
class SetThemeCookie
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->hasHeader('X-Theme')) {
            $theme = $request->header('X-Theme') === 'dark' ? 'dark' : 'light';
            $response->withCookie(cookie('theme', $theme, 60 * 24 * 365));
        }

        return $response;
    }
}
