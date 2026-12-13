<?php

namespace App\Http\Middleware;

use Closure;

class EnsureUserIsSuperAdmin
{
    public function handle($request, Closure $next)
    {
        if (!$request->user() || !$request->user()->is_super_admin) {
            abort(403);
        }

        return $next($request);
    }
}
