<?php

namespace Tests;

use App\Models\Player;
use App\Support\PageToken;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'logging.channels.security' => config('logging.channels.null'),
            'logging.channels.audit' => config('logging.channels.null'),
        ]);
    }

    protected function withPageToken(): static
    {
        $this->app['session']->start();

        if (! $this->app['session']->token())
        {
            $this->app['session']->put('_token', Str::random(40));
        }

        return $this->withHeaders([
            'X-Requested-With' => 'XMLHttpRequest',
            'X-Page-Token' => app(PageToken::class)->issue($this->app['session']->driver()),
        ]);
    }

    protected function actingAsPlayer(Player $player): static
    {
        return $this->withSession(['player_token' => $player->participant_token])->withPageToken();
    }
}
