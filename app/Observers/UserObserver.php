<?php

namespace App\Observers;

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Cache;

class UserObserver
{
    private function isCompleteUserModel(User $user): bool
    {
        $attributes = $user->getAttributes();

        return array_key_exists('username', $attributes)
            && array_key_exists('password', $attributes)
            && array_key_exists('is_super_admin', $attributes);
    }

    public function updating(User $user)
    {
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
    }

    /**
     * @param User $user
     */
    public function saved(User $user)
    {
        if ($this->isCompleteUserModel($user)) {
            Cache::put("user.{$user->id}", $user, now()->addMinutes(60));
            return;
        }

        Cache::forget("user.{$user->id}");
    }
    /**
     * @param User $user
     */
    public function deleted(User $user)
    {
        Cache::forget("user.{$user->id}");
    }
    /**
     * @param User $user
     */
    public function restored(User $user)
    {
        if ($this->isCompleteUserModel($user)) {
            Cache::put("user.{$user->id}", $user, now()->addMinutes(60));
            return;
        }

        Cache::forget("user.{$user->id}");
    }
    /**
     * @param User $user
     */
    public function retrieved(User $user)
    {
        if ($this->isCompleteUserModel($user)) {
            Cache::add("user.{$user->id}", $user, now()->addMinutes(60));
        }
    }
}
