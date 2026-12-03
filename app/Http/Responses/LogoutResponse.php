<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;

// Inertia keeps every page it showed in the browser history. On logout we
// tell it to throw away the key to those pages, so pressing Back asks the
// server again and lands on the login page instead of the old dashboard.
class LogoutResponse implements LogoutResponseContract
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson()) {
            return new JsonResponse('', 204);
        }

        // after Fortify cleared the session, so this flag survives
        Inertia::clearHistory();

        return redirect('/');
    }
}
