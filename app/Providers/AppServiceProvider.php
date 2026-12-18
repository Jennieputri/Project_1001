<?php

namespace App\Providers;

use App\Http\Middleware\IdentifyPlayer;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->trustConfiguredProxies();
        $this->defineRateLimits();
        Gate::define('manage-users', fn (User $user): bool => $user->isAdmin());

        if (config('security.force_https'))
        {
            URL::forceScheme('https');
        }
    }

    private function trustConfiguredProxies(): void
    {
        $proxies = config('security.trusted_proxies');

        if (config('security.trust_cloudflare'))
        {
            $proxies = [...$proxies, ...config('security.cloudflare_ranges')];
        }

        if ($proxies !== [])
        {
            TrustProxies::at($proxies);
        }
    }

    private function defineRateLimits(): void
    {
        RateLimiter::for('data', fn (Request $request): Limit => Limit::perMinute(config('security.limits.data_per_minute'))
            ->by($this->accountKey($request)));

        RateLimiter::for('join', fn (Request $request): Limit => Limit::perMinute(config('security.limits.join_per_minute'))
            ->by('ip:'.$request->ip()));

        RateLimiter::for('open-rooms', fn (Request $request): Limit => Limit::perMinute(config('security.limits.open_rooms_per_minute'))
            ->by('ip:'.$request->ip()));

        RateLimiter::for('export', fn (Request $request): Limit => Limit::perHour(config('security.limits.exports_per_hour'))
            ->by($this->accountKey($request)));
    }

    private function accountKey(Request $request): string
    {
        if ($request->user() && $request->is('ajax/admin/*', 'admin/*'))
        {
            return 'admin:'.$request->user()->username;
        }

        $playerToken = $request->session()->get(IdentifyPlayer::SESSION_KEY);

        return $playerToken ? 'player:'.hash('sha256', $playerToken) : 'ip:'.$request->ip();
    }
}
