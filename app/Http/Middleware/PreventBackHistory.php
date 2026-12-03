<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Pages shown to a signed-in user are never kept by the browser, so after
// logging out, the Back button can't bring the dashboard back up.
// (Inertia's own copy of each page is handled by history encryption,
// see config/inertia.php and LogoutResponse.)
class PreventBackHistory
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // book covers are safe to cache: they're public pictures
        if ($request->user() && ! $request->routeIs('books.cover')) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }

        return $response;
    }
}
