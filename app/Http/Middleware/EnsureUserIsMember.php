<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsMember
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isStaff()) {
            if ($request->routeIs('my-library', 'reservations.index')) {
                return redirect()->route($request->user()->isAdmin() ? 'admin.dashboard' : 'librarian.dashboard')
                    ->with('warning', 'Library staff cannot borrow books.');
            }

            abort(403, 'Library staff cannot borrow books');
        }

        return $next($request);
    }
}
