<?php

namespace App\Flare\Services;

use App\Flare\Models\Session;
use App\Flare\Models\User;

class UserOnlineService
{
    /**
     * Determine whether the user is online by checking for a stored session.
     *
     * @param User $user
     * @return bool
     */
    public function isOnline(User $user): bool
    {
        return Session::where('user_id', $user->id)->exists();
    }
}
