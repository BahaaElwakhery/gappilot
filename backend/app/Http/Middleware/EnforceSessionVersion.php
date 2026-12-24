<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceSessionVersion
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $current = (int) $user->session_version;
        $stored = $request->session()->get('gappilot_session_version');

        if (!is_int($stored) || $stored !== $current) {
            auth('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json([
                'message' => 'Your session has expired. Please sign in again.',
            ], 401);
        }

        return $next($request);
    }
}
