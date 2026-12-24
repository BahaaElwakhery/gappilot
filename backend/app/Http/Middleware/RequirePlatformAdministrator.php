<?php

namespace App\Http\Middleware;

use App\Models\PlatformAdministrator;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePlatformAdministrator
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');

        if (! $user) {
            abort(401);
        }

        $authorized = PlatformAdministrator::query()
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->exists();

        if (! $authorized) {
            abort(403);
        }

        return $next($request);
    }
}
