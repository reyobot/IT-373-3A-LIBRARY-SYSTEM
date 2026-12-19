<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsMember
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isAdmin()) {
            if ($request->routeIs('my-library', 'reservations.index')) {
                return redirect()->route('admin.dashboard')
                    ->with('warning', 'Admins cannot borrow books.');
            }

            abort(403, 'Admins cannot borrow books');
        }

        return $next($request);
    }
}
