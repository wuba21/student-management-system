<?php

namespace App\Http\Middleware;

use Closure;

class SetLogViewerBackUrl
{
    public function handle($request, Closure $next)
    {
        config(['log-viewer.back_to_system_url' => $request->root()]);

        return $next($request);
    }
}
