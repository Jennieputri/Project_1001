<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginThrottle
{
    public function secondsUntilUnlocked(string $username, string $ip): int
    {
        $seconds = 0;

        foreach ($this->limits($username, $ip) as $key => $maximumAttempts)
        {
            if (RateLimiter::tooManyAttempts($key, $maximumAttempts))
            {
                $seconds = max($seconds, RateLimiter::availableIn($key));
            }
        }

        return $seconds;
    }

    public function recordFailure(string $username, string $ip): void
    {
        foreach (array_keys($this->limits($username, $ip)) as $key)
        {
            RateLimiter::hit($key, config('security.login.lockout_seconds'));
        }

        Log::channel('security')->notice('admin_login_failed', [
            'username' => Str::limit($username, 50, ''),
            'ip' => $ip,
            'locked' => $this->secondsUntilUnlocked($username, $ip) > 0,
        ]);
    }

    public function clear(string $username, string $ip): void
    {
        foreach (array_keys($this->limits($username, $ip)) as $key)
        {
            RateLimiter::clear($key);
        }
    }

    private function limits(string $username, string $ip): array
    {
        $usernameKey = 'login:'.hash('sha256', Str::lower($username));

        return [
            $usernameKey.':'.$ip => config('security.login.attempts_per_client'),
            $usernameKey => config('security.login.attempts_per_username'),
        ];
    }
}
