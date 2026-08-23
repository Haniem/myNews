<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsNotBlocked
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->blocked_at !== null) {
            return response()->json(['message' => 'Your account is blocked.', 'reason' => $request->user()->blocked_reason], 403);
        }
        return $next($request);
    }
}
