<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class PermissionMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next, $permission = null)
    {
        // Enforce pending force-logout before any role or permission bypass
        if($request->user()->force_logout){
            $request->user()->force_logout = 0;
            $request->user()->save();

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login');
        }

        // for super admin no need to check permissions
        if($request->user()->is_super_admin) {
            return $next($request);
        }

        $routeName = $permission ?: $request->route()->getName();

        if(!$request->user()->can($routeName)) {
            if($request->ajax()) {
                return response('Access denied!', 401);
            }
            abort(401);
        }

        return $next($request);
    }
}
