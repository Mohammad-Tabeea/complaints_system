<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureEmailIsVerifiedForApi
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user || ! $user->email_verified_at) {
            return response()->json([
                'data' => null,
                'message' => 'Your email address is not verified.',
                'code' => 403
            ], 403);
        }

        return $next($request);
    }
}
