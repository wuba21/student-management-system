<?php

namespace App\Services;

use App\Http\Helpers\AppHelper;
use App\Role;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

class AuthenticatedLoginService
{
    public function complete(Request $request, User $user)
    {
        $role = $user->role;
        if (!$role) {
            throw new RuntimeException('The authenticated account does not have an assigned role.');
        }

        $assignedRole = Role::find($role->role_id);
        if (!$assignedRole) {
            throw new RuntimeException('The authenticated account is assigned to a role that no longer exists.');
        }

        $request->session()->regenerate();
        $request->session()->put([
            'user_session_sha1' => AppHelper::getUserSessionHash(),
            'user_role_id' => $role->role_id,
        ]);
        if ($user->is_super_admin && $user->two_factor_confirmed_at && $user->two_factor_secret) {
            $request->session()->put('two_factor.verified_user_id', $user->getKey());
            $request->session()->forget('two_factor.setup_prompted_user_id');
        } else {
            $request->session()->forget('two_factor.verified_user_id');
        }
        app(AuditLogger::class)->record('auth.login_succeeded', $user);

        $appSettings = AppHelper::getAppSettings(null, true);
        Cache::put('default_academic_year', AppHelper::getAcademicYear());

        if ($user->is_super_admin && (!$user->two_factor_confirmed_at || !$user->two_factor_secret)) {
            $request->session()->put('two_factor.setup_prompted_user_id', $user->getKey());

            return redirect()->route('two_factor.settings')
                ->with('warning', 'Set up two-factor authentication to continue.');
        }

        if (!count($appSettings)) {
            return redirect()->intended('dashboard')->with(
                'warning',
                "Please update institute information <a href='".route('settings.institute')."'> <b>Here</b></a>"
            );
        }

        $roleName = $user->is_super_admin ? 'Super Admin' : $assignedRole->name;

        return redirect()->intended('dashboard')->with(
            'success',
            "Welcome to your {$roleName} dashboard."
        );
    }
}
