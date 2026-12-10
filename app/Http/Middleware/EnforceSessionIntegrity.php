<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceSessionIntegrity
{
    const SESSION_KEY = 'session_integrity';

    public function handle(Request $request, Closure $next): Response
    {
        $session = $request->session();

        if ($session->has(self::SESSION_KEY) && ! $this->isTrustworthy($request))
        {
            $session->invalidate();
            $session->regenerateToken();
        }

        if (! $session->has(self::SESSION_KEY))
        {
            self::stamp($request);
        }

        return $next($request);
    }

    public static function stamp(Request $request): void
    {
        $request->session()->put(self::SESSION_KEY, [
            'started_at' => now()->getTimestamp(),
            'fingerprint' => self::fingerprint($request),
        ]);
    }

    private function isTrustworthy(Request $request): bool
    {
        $integrity = $request->session()->get(self::SESSION_KEY);
        $ageInSeconds = now()->getTimestamp() - $integrity['started_at'];
        $isFresh = $ageInSeconds <= config('security.session.absolute_minutes') * 60;

        return $isFresh && hash_equals($integrity['fingerprint'], self::fingerprint($request));
    }

    private static function fingerprint(Request $request): string
    {
        $clientAddress = config('security.session.bind_ip') ? $request->ip() : '';

        $browserFamily = preg_replace('/[\d._]+/', '', (string) $request->userAgent());

        return hash('sha256', $browserFamily.'|'.$clientAddress);
    }
}
