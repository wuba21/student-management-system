<?php

namespace App\Http\Middleware;

use Closure;

class ReadOnlyLogViewerMiddleware
{
    public function handle($request, Closure $next)
    {
        $routePath = trim(config('log-viewer.route_path', 'logs'), '/');
        $requestPath = trim($request->path(), '/');
        $destructivePost = $request->isMethod('POST')
            && (
                $requestPath === $routePath.'/api/clear-cache-all'
                || $requestPath === $routePath.'/api/delete-multiple-files'
                || preg_match(
                    '~^'.preg_quote($routePath, '~').'/api/(?:files|folders)/[^/]+/clear-cache$~',
                    $requestPath
                )
            );

        if ($request->isMethod('DELETE')
            || $destructivePost
            || $request->query->has('clean')
            || $request->query->has('del')
            || $request->query->has('delall')) {
            abort(405);
        }

        return $next($request);
    }
}
