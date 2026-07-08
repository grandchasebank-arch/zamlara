<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureHasMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $member = $request->user()?->member;

        if ($member === null) {
            return response()->json([
                'success' => false,
                'error' => 'No member profile linked to this account.',
                'code' => 'FORBIDDEN',
            ], 403);
        }

        return $next($request);
    }
}
