<?php

namespace App\Http\Controllers\Player;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnforceSessionIntegrity;
use App\Http\Middleware\IdentifyPlayer;
use App\Http\Requests\JoinRoomRequest;
use App\Models\Room;
use App\Services\PlayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class JoinController extends Controller
{
    public function show(?string $code = null): View
    {
        return view('home', ['prefilledCode' => $code]);
    }

    public function store(JoinRoomRequest $request, PlayService $play): JsonResponse
    {
        $failureKey = 'join-failed:'.$request->ip();

        if (RateLimiter::tooManyAttempts($failureKey, config('security.join.failed_codes_per_client')))
        {
            Log::channel('security')->warning('room_code_guessing', ['ip' => $request->ip()]);

            return response()->json(['message' => 'Terlalu banyak kode salah dari jaringan ini. Coba lagi beberapa menit lagi.'], 429);
        }

        $room = Room::firstWhere('room_code', $request->validated('code'));

        if ($room === null)
        {
            RateLimiter::hit($failureKey, config('security.join.window_seconds'));

            return response()->json([
                'message' => 'Kode room tidak ditemukan.',
                'errors' => ['code' => ['Kode room tidak ditemukan. Cek lagi angka di layar pemandu.']],
            ], 422);
        }

        $player = $play->join($room, $request->validated('name'));
        $request->session()->regenerate();
        EnforceSessionIntegrity::stamp($request);
        $request->session()->put(IdentifyPlayer::SESSION_KEY, $player->participant_token);

        return response()->json(['redirect' => route('player.lobby')], 201);
    }

    public function leave(Request $request): RedirectResponse
    {
        $request->session()->forget(IdentifyPlayer::SESSION_KEY);
        $request->session()->regenerate();

        return redirect()->route('home');
    }
}
