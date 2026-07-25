<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortalMember
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->member === null && ! $request->routeIs(['dashboard', 'portal.account'])) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'No member profile linked to this account.');
        }

        return $next($request);
    }
}
