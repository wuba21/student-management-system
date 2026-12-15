<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Schema;

class EnsureEmailIsVerified
{
    public function handle($request, Closure $next)
    {
        $user = $request->user();
        if ($user && $user->is_super_admin) {
            return $next($request);
        }

        if ($user
            && $user->email
            && Schema::hasColumn($user->getTable(), 'email_verified_at')
            && !$user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        return $next($request);
    }
}
