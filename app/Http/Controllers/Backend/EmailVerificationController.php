<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EmailVerificationController extends Controller
{
    public function notice()
    {
        return view('backend.user.verify_email');
    }

    public function verify(Request $request, $id, $hash, AuditLogger $auditLogger)
    {
        $user = User::findOrFail($id);
        abort_unless(hash_equals(sha1($user->getEmailForVerification()), (string) $hash), 403);

        if (!$user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
            $auditLogger->record('auth.email_verified', $user);
        }

        if (Auth::check() && (string) Auth::id() === (string) $id) {
            return redirect()->route('user.dashboard')->with('success', 'Your email address has been verified.');
        }

        return redirect()->route('login')->with('success', 'Your email address has been verified. You may now sign in.');
    }

    public function resend(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('user.dashboard');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('success', 'A new verification link has been queued for delivery.');
    }
}
