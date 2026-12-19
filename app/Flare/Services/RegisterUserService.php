<?php

namespace App\Flare\Services;

use App\Flare\Models\User;
use App\Game\Core\Traits\ResponseBuilder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Hash;

class RegisterUserService
{
    use ResponseBuilder;

    /**
     * Create the new user unless their address is banned, the address already holds ten accounts outside a local install, or the email is already registered.
     *
     * @param string $email
     * @param string $password
     * @param string $ip
     * @return array
     */
    public function registerUser(string $email, string $password, string $ip): array
    {
        $bannedUser = User::where('ip_address', $ip)->where('is_banned', true)->first();

        if (! is_null($bannedUser)) {
            return $this->errorResult('You have been banned until: '.$this->bannedUntil($bannedUser));
        }

        if (User::where('ip_address', $ip)->count() >= 10 && config('app.env') !== 'local') {
            return $this->errorResult('You cannot register anymore characters.');
        }

        try {
            $user = User::create([
                'email' => $email,
                'password' => Hash::make($password),
                'ip_address' => $ip,
                'last_logged_in' => now(),
                'guide_enabled' => true,
            ]);
        } catch (UniqueConstraintViolationException) {
            return $this->errorResult('That email address is already registered.');
        }

        return $this->successResult(['user' => $user]);
    }

    /**
     * Describe when the banned user's ban ends.
     *
     * @param User $bannedUser
     * @return string
     */
    private function bannedUntil(User $bannedUser): string
    {
        if (is_null($bannedUser->unbanned_at)) {
            return 'Forever.';
        }

        return $bannedUser->unbanned_at->format('l jS \\of F Y h:i:s A').' '.$bannedUser->unbanned_at->timezoneName.'.';
    }
}
