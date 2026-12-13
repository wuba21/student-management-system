<?php

namespace App\Services;

use App\User;
use Illuminate\Support\Facades\DB;

class LoginLockoutService
{
    public const MAX_FAILURES = 5;
    public const FAILURE_WINDOW_MINUTES = 15;
    public const LOCKOUT_MINUTES = 15;

    public function lockedUntil(string $username)
    {
        $user = User::where('username', $username)->first(['id', 'locked_until']);
        if ($user && $user->locked_until && $user->locked_until->isFuture()) {
            return $user->locked_until;
        }

        return null;
    }

    public function recordFailure(string $username)
    {
        return DB::transaction(function () use ($username) {
            $user = User::where('username', $username)->lockForUpdate()->first();
            if (!$user) {
                return null;
            }

            $now = now();
            if ($user->locked_until && $user->locked_until->isFuture()) {
                return $user->locked_until;
            }

            $window = $user->login_failure_window_started_at;
            $windowIsActive = $window && $window->greaterThan(
                $now->copy()->subMinutes(self::FAILURE_WINDOW_MINUTES)
            );
            $failures = $windowIsActive ? (int) $user->failed_login_attempts : 0;
            $failures++;
            $lockedUntil = $failures >= self::MAX_FAILURES
                ? $now->copy()->addMinutes(self::LOCKOUT_MINUTES)
                : null;

            DB::table('users')->where('id', $user->getKey())->update([
                'failed_login_attempts' => $lockedUntil ? 0 : $failures,
                'login_failure_window_started_at' => $lockedUntil ? null : ($windowIsActive ? $window : $now),
                'locked_until' => $lockedUntil,
                'updated_at' => $now,
            ]);

            return $lockedUntil;
        });
    }

    public function clear(User $user): void
    {
        DB::table($user->getTable())->where($user->getKeyName(), $user->getKey())->update([
            'failed_login_attempts' => 0,
            'login_failure_window_started_at' => null,
            'locked_until' => null,
            'updated_at' => now(),
        ]);
    }
}
