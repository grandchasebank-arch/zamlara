<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMemberIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $email = $request->user()?->email;

        // Bridge: portal user may call admin API if a matching active staff row exists.
        $isStaff = filled($email)
            && Admin::query()
                ->where('email', $email)
                ->where('status', 'active')
                ->exists();

        if (! $isStaff) {
            return response()->json([
                'success' => false,
                'error' => 'You do not have permission to perform this action.',
                'code' => 'FORBIDDEN',
            ], 403);
        }

        return $next($request);
    }
}
