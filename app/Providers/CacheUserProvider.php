<?php

namespace App\Providers;


use App\User;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Hashing\Hasher as HasherContract;
use Illuminate\Support\Facades\Cache;


/**
 * Class CacheUserProvider
 * @package App\Auth
 */
class CacheUserProvider extends EloquentUserProvider
{
    /**
     * CacheUserProvider constructor.
     * @param HasherContract $hasher
     */
    public function __construct(HasherContract $hasher)
    {
        parent::__construct($hasher, User::class);
    }
    /**
     * @param mixed $identifier
     * @return \Illuminate\Contracts\Auth\Authenticatable|null
     */
    public function retrieveById($identifier)
    {
        $cached = Cache::get("user.$identifier");
        if (
            $cached instanceof User
            && array_key_exists('username', $cached->getAttributes())
            && array_key_exists('password', $cached->getAttributes())
            && array_key_exists('is_super_admin', $cached->getAttributes())
        ) {
            return $cached;
        }

        $user = parent::retrieveById($identifier);
        if ($user) {
            Cache::put("user.$identifier", $user, now()->addMinutes(60));
        }

        return $user;
    }
}