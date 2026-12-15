<?php

namespace App\Http\Middleware;

use Closure;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next, $role, $permission = null)
    {
        if (optional($request->user())->is_super_admin) {
            return $next($request);
        }

        if(!$request->user()->hasRole($role)) {
            if($request->ajax()) {
                return response('Access denied!', 403);
            }
            abort(403);
        }
        if($permission !== null && !$request->user()->can($permission)) {
            if($request->ajax()) {
                return response('Access denied!', 403);
            }
            abort(403);
        }
        return $next($request);
    }
}
