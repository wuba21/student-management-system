<?php

namespace App\Http\Middleware;

use App\Services\AuditLogger;
use App\Services\LoginLockoutService;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class ThrottleLoginAttempts
{
    public function handle($request, Closure $next)
    {
        $key = $this->key($request);
        $username = $request->input('username', '');
        $username = is_string($username) ? $username : '';
        $lockedUntil = app(LoginLockoutService::class)->lockedUntil(
            $username
        );
        if ($lockedUntil) {
            return redirect()->route('login')
                ->with('error', 'Too many failed sign-in attempts. Please wait before trying again.');
        }

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $retryAfter = RateLimiter::availableIn($key);
            if (Cache::add('login:lock-audit:'.$key, true, max(1, $retryAfter))) {
                app(AuditLogger::class)->record('auth.login_locked', null, [
                    'username' => $username,
                    'retry_after_seconds' => $retryAfter,
                ]);
            }

            return redirect()->route('login')
                ->with('error', 'Too many failed sign-in attempts. Please wait before trying again.');
        }

        return $next($request);
    }

    public static function keyFor($request): string
    {
        $username = $request->input('username', '');
        $username = is_string($username) ? Str::lower(trim($username)) : '';

        return 'login:'.sha1($username.'|'.$request->ip());
    }

    private function key($request): string
    {
        return static::keyFor($request);
    }
}
