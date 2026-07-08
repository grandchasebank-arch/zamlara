<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMemberIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $member = $request->user()?->member;

        if ($member === null || ! $member->isAdmin()) {
            return response()->json([
                'success' => false,
                'error' => 'You do not have permission to perform this action.',
                'code' => 'FORBIDDEN',
            ], 403);
        }

        return $next($request);
    }
}
