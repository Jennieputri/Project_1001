<?php

namespace App\Support;

use App\Enums\PageTokenState;
use Illuminate\Contracts\Session\Session;

class PageToken
{
    public function issue(Session $session): string
    {
        $expiresAt = now()->addMinutes(config('security.page_token_minutes'))->getTimestamp();
        $claims = $expiresAt.'.'.$this->sessionBinding($session);

        return $claims.'.'.$this->sign($claims);
    }

    public function inspect(?string $token, Session $session): PageTokenState
    {
        if ($token === null || $token === '')
        {
            return PageTokenState::Stale;
        }

        $parts = explode('.', $token);

        if (count($parts) !== 3)
        {
            return PageTokenState::Forged;
        }

        [$expiresAt, $binding, $signature] = $parts;

        if (! hash_equals($this->sign($expiresAt.'.'.$binding), $signature))
        {
            return PageTokenState::Forged;
        }

        $isExpired = (int) $expiresAt < now()->getTimestamp();
        $belongsToSession = hash_equals($this->sessionBinding($session), $binding);

        return $isExpired || ! $belongsToSession ? PageTokenState::Stale : PageTokenState::Valid;
    }

    private function sessionBinding(Session $session): string
    {
        return substr(hash('sha256', (string) $session->token()), 0, 32);
    }

    private function sign(string $claims): string
    {
        return hash_hmac('sha256', $claims, (string) config('app.key'));
    }
}
