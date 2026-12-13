<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\AuthenticatedLoginService;
use App\Services\LoginLockoutService;
use App\Services\TotpService;
use App\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class TwoFactorController extends Controller
{
    public function challenge(Request $request)
    {
        if (!$this->pendingUser($request)) {
            $request->session()->forget(['two_factor.pending_user_id', 'two_factor.remember']);

            return redirect()->route('login');
        }

        return view('backend.user.two_factor_challenge');
    }

    public function verifyChallenge(
        Request $request,
        TotpService $totp,
        AuditLogger $auditLogger,
        LoginLockoutService $lockoutService,
        AuthenticatedLoginService $loginService
    ) {
        $validated = $request->validate([
            'code' => 'required|string|max:32',
        ]);
        $user = $this->pendingUser($request);
        if (!$user) {
            $request->session()->forget(['two_factor.pending_user_id', 'two_factor.remember']);

            return redirect()->route('login');
        }

        $key = $this->challengeKey($user, $request);
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->auditChallengeLock($auditLogger, $user, $key);

            return back()->withErrors([
                'code' => 'Too many verification attempts. Please wait before trying again.',
            ]);
        }

        if (!$this->verifyUserCode($user, $validated['code'], $totp)) {
            RateLimiter::hit($key, 300);
            $auditLogger->record('auth.two_factor_failed', $user);
            if (RateLimiter::tooManyAttempts($key, 5)) {
                $this->auditChallengeLock($auditLogger, $user, $key);
            }

            return back()->withErrors(['code' => 'The verification code is incorrect.']);
        }

        RateLimiter::clear($key);
        $remember = (bool) $request->session()->get('two_factor.remember');
        $request->session()->forget(['two_factor.pending_user_id', 'two_factor.remember']);
        Auth::login($user, $remember);
        $lockoutService->clear($user);

        return $loginService->complete($request, $user);
    }

    public function settings(Request $request, TotpService $totp, AuditLogger $auditLogger)
    {
        $user = $request->user();
        $enabled = $user->two_factor_confirmed_at && $user->two_factor_secret;

        if ($enabled) {
            return view('backend.user.two_factor_settings', [
                'enabled' => true,
                'secret' => null,
                'provisioningUri' => null,
                'qrCodeDataUri' => null,
                'setupFingerprint' => null,
                'recoveryCodeCount' => count($user->two_factor_recovery_codes ?: []),
                'recoveryCodes' => $request->session()->get('two_factor.recovery_codes'),
            ]);
        }

        $request->session()->put('two_factor.setup_prompted_user_id', $user->getKey());
        if ($user->two_factor_confirmed_at) {
            $user->two_factor_confirmed_at = null;
            $user->two_factor_recovery_codes = null;
        }
        if (!$user->two_factor_secret) {
            $secret = $totp->generateSecret();
            $user->two_factor_secret = Crypt::encryptString($secret);
            $user->two_factor_last_used_counter = null;
            $user->save();
            $auditLogger->record('auth.two_factor_setup_started', $user);
        } else {
            $secret = Crypt::decryptString($user->two_factor_secret);
        }

        $provisioningUri = $totp->provisioningUri($user, $secret);

        return response()->view('backend.user.two_factor_settings', [
            'enabled' => false,
            'secret' => $secret,
            'provisioningUri' => $provisioningUri,
            'qrCodeDataUri' => $this->qrCodeDataUri($provisioningUri),
            'setupFingerprint' => hash('sha256', $secret),
            'recoveryCodeCount' => 0,
            'recoveryCodes' => null,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function regenerateSetupSecret(Request $request, TotpService $totp, AuditLogger $auditLogger)
    {
        $user = $request->user();
        if ($user->two_factor_confirmed_at && $user->two_factor_secret) {
            return redirect()->route('two_factor.settings')
                ->with('error', 'Two-factor authentication is enabled. Disable it before creating a new setup key.');
        }

        $secret = $totp->generateSecret();
        $user->two_factor_secret = Crypt::encryptString($secret);
        $user->two_factor_last_used_counter = null;
        $user->two_factor_recovery_codes = null;
        $user->save();
        RateLimiter::clear($this->setupKey($user, $request));
        $auditLogger->record('auth.two_factor_setup_secret_regenerated', $user);

        return redirect()->route('two_factor.settings')
            ->with('success', 'A new setup key was generated. The previous key is no longer valid.');
    }

    public function confirm(Request $request, TotpService $totp, AuditLogger $auditLogger)
    {
        $user = $request->user();
        if ($user->two_factor_confirmed_at && $user->two_factor_secret) {
            return redirect()->route('two_factor.settings')
                ->with('error', 'Two-factor authentication is already enabled.');
        }

        $submittedFingerprint = $request->input('setup_fingerprint');
        if (
            !$user->two_factor_secret
            || !is_string($submittedFingerprint)
            || !preg_match('/^[a-f0-9]{64}$/i', $submittedFingerprint)
            || !hash_equals(
                hash('sha256', Crypt::decryptString($user->two_factor_secret)),
                strtolower($submittedFingerprint)
            )
        ) {
            $auditLogger->record('auth.two_factor_setup_stale_key', $user);

            return back()->withErrors([
                'code' => 'This setup page is out of date. Refresh it and scan the current QR code before trying again.',
            ]);
        }

        $validated = $request->validate(['code' => 'required|digits:6']);
        $key = $this->setupKey($user, $request);

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['code' => 'Too many verification attempts. Please wait before trying again.']);
        }

        if (!$totp->verifyAndConsume($user, $validated['code'])) {
            RateLimiter::hit($key, 300);
            $auditLogger->record('auth.two_factor_setup_failed', $user);

            return back()->withErrors(['code' => 'The verification code is incorrect.']);
        }

        RateLimiter::clear($key);
        [$codes, $hashes] = $this->generateRecoveryCodes();
        $user->two_factor_confirmed_at = now();
        $user->two_factor_recovery_codes = $hashes;
        $user->save();
        $request->session()->forget('two_factor.setup_prompted_user_id');
        $request->session()->put('two_factor.verified_user_id', $user->getKey());
        $auditLogger->record('auth.two_factor_enabled', $user, ['recovery_code_count' => count($codes)]);
        $request->session()->flash('two_factor.recovery_codes', $codes);

        return redirect()->route('two_factor.settings')
            ->with('success', 'Two-factor authentication is enabled. Save these recovery codes now.');
    }

    public function rotateRecoveryCodes(
        Request $request,
        TotpService $totp,
        AuditLogger $auditLogger
    ) {
        $validated = $request->validate([
            'password' => 'required|string',
            'code' => 'required|string|max:32',
        ]);
        $user = $request->user();

        if (!$user->two_factor_confirmed_at || !$user->two_factor_secret) {
            return redirect()->route('two_factor.settings')
                ->with('error', 'Enable two-factor authentication before changing recovery codes.');
        }

        if (!Hash::check($validated['password'], $user->password)
            || !$this->verifyUserCode($user, $validated['code'], $totp)) {
            return back()->withErrors(['code' => 'The password or verification code is incorrect.']);
        }

        [$codes, $hashes] = $this->generateRecoveryCodes();
        $user->two_factor_recovery_codes = $hashes;
        $user->save();
        $auditLogger->record('auth.two_factor_recovery_codes_rotated', $user, [
            'recovery_code_count' => count($codes),
        ]);
        $request->session()->flash('two_factor.recovery_codes', $codes);

        return redirect()->route('two_factor.settings')
            ->with('success', 'New recovery codes generated. Save them now; previous codes no longer work.');
    }

    public function disable(Request $request, TotpService $totp, AuditLogger $auditLogger)
    {
        $validated = $request->validate([
            'password' => 'required|string',
            'code' => 'required|string|max:32',
        ]);
        $user = $request->user();

        if (!$user->two_factor_confirmed_at || !$user->two_factor_secret) {
            return redirect()->route('two_factor.settings')
                ->with('error', 'Two-factor authentication is not currently enabled.');
        }

        if (!Hash::check($validated['password'], $user->password)
            || !$this->verifyUserCode($user, $validated['code'], $totp)) {
            return back()->withErrors(['code' => 'The password or verification code is incorrect.']);
        }

        $user->two_factor_secret = null;
        $user->two_factor_confirmed_at = null;
        $user->two_factor_recovery_codes = null;
        $user->two_factor_last_used_counter = null;
        $user->save();
        $request->session()->forget('two_factor.verified_user_id');
        $request->session()->put('two_factor.setup_prompted_user_id', $user->getKey());
        $auditLogger->record('auth.two_factor_disabled', $user);

        return redirect()->route('two_factor.settings')
            ->with('success', 'Two-factor authentication was disabled. You will be asked to set it up again at your next sign-in.');
    }

    private function pendingUser(Request $request): ?User
    {
        $user = User::find($request->session()->get('two_factor.pending_user_id'));
        if (
            !$user
            || !$user->is_super_admin
            || !$user->status
            || !$user->two_factor_confirmed_at
            || !$user->two_factor_secret
        ) {
            return null;
        }

        return $user;
    }

    private function verifyUserCode(User $user, string $code, TotpService $totp): bool
    {
        $normalized = strtoupper(preg_replace('/[^A-Z0-9]/', '', trim($code)));
        if (preg_match('/^\d{6}$/', $normalized)) {
            return $totp->verifyAndConsume($user, $normalized);
        }

        $codeHash = hash('sha256', $normalized);
        $codes = $user->two_factor_recovery_codes ?: [];
        foreach ($codes as $index => $storedHash) {
            if (hash_equals($storedHash, $codeHash)) {
                unset($codes[$index]);
                $user->two_factor_recovery_codes = array_values($codes);
                $user->save();

                return true;
            }
        }

        return false;
    }

    private function generateRecoveryCodes(): array
    {
        $codes = [];
        $hashes = [];

        for ($index = 0; $index < 8; $index++) {
            $raw = strtoupper(bin2hex(random_bytes(12)));
            $codes[] = implode('-', str_split($raw, 4));
            $hashes[] = hash('sha256', $raw);
        }

        return [$codes, $hashes];
    }

    private function challengeKey(User $user, Request $request): string
    {
        return 'two-factor:challenge:'.sha1($user->getKey().'|'.$request->ip());
    }

    private function setupKey(User $user, Request $request): string
    {
        return 'two-factor:setup:'.sha1($user->getKey().'|'.$request->ip());
    }

    private function auditChallengeLock(AuditLogger $auditLogger, User $user, string $key): void
    {
        $retryAfter = max(1, RateLimiter::availableIn($key));
        if (Cache::add('two-factor:lock-audit:'.$key, true, $retryAfter)) {
            $auditLogger->record('auth.two_factor_locked', $user, [
                'retry_after_seconds' => $retryAfter,
            ]);
        }
    }

    private function qrCodeDataUri(string $provisioningUri): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle(256, 4),
            new SvgImageBackEnd()
        );

        return 'data:image/svg+xml;base64,'.base64_encode(
            (new Writer($renderer))->writeString($provisioningUri)
        );
    }
}
