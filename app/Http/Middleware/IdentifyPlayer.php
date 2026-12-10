<?php

namespace App\Http\Middleware;

use App\Models\Player;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IdentifyPlayer
{
    const SESSION_KEY = 'player_token';

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->session()->get(self::SESSION_KEY);
        $player = $token ? Player::with('room')->firstWhere('participant_token', $token) : null;

        if ($player === null || $player->room === null)
        {
            $request->session()->forget(self::SESSION_KEY);

            return $request->is('ajax/*')
                ? response()->json(['message' => 'Sesi peserta berakhir.', 'redirect' => route('home')], 401)
                : redirect()->route('home');
        }

        $request->attributes->set('player', $player);

        return $next($request);
    }
}
