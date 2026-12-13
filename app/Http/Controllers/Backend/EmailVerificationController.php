<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;

class EmailVerificationController extends Controller
{
    public function notice()
    {
        return view('backend.user.verify_email');
    }

    public function verify(Request $request, $id, $hash, AuditLogger $auditLogger)
    {
        $user = $request->user();
        abort_unless((string) $user->getKey() === (string) $id, 403);
        abort_unless(hash_equals(sha1($user->getEmailForVerification()), (string) $hash), 403);

        if (!$user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
            $auditLogger->record('auth.email_verified', $user);
        }

        return redirect()->route('user.dashboard')->with('success', 'Your email address has been verified.');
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
