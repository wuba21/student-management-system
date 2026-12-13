<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class EnsureTwoFactorEnrolled
{
    public function handle($request, Closure $next)
    {
        $user = $request->user();
        if (!$user || !$user->exists || !$user->is_super_admin) {
            return $next($request);
        }

        $enrolled = $user->two_factor_confirmed_at && $user->two_factor_secret;
        if (!$enrolled) {
            if ($request->routeIs(
                'two_factor.settings',
                'two_factor.confirm',
                'two_factor.regenerate_setup',
                'two_factor.disable',
                'two_factor.recovery.rotate'
            )) {
                return $next($request);
            }

            if (
                (string) $request->session()->get('two_factor.setup_prompted_user_id')
                === (string) $user->getKey()
            ) {
                return $next($request);
            }

            $request->session()->put('two_factor.setup_prompted_user_id', $user->getKey());

            return redirect()->route('two_factor.settings')
                ->with('warning', 'Set up two-factor authentication to continue.');
        }

        if ((string) $request->session()->get('two_factor.verified_user_id') === (string) $user->getKey()) {
            return $next($request);
        }

        $remember = Auth::viaRemember();
        Auth::logout();
        $request->session()->forget([
            'user_session_sha1',
            'user_role_id',
            'two_factor.verified_user_id',
        ]);
        $request->session()->regenerate();
        $request->session()->put([
            'two_factor.pending_user_id' => $user->getKey(),
            'two_factor.remember' => $remember,
        ]);

        return redirect()->route('two_factor.challenge');

    }
}
