<?php

namespace App\Http\Controllers\Player;

use App\Http\Controllers\Controller;
use App\Models\Player;
use App\Services\PlayService;
use App\Services\RoomReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlayPageController extends Controller
{
    public function lobby(Request $request): View|RedirectResponse
    {
        $player = $request->attributes->get('player');

        return $this->showOrMove($player, 'player.lobby', fn (): View => view('player.lobby', [
            'player' => $player,
            'room' => $player->room,
        ]));
    }

    public function play(Request $request): View|RedirectResponse
    {
        $player = $request->attributes->get('player');

        return $this->showOrMove($player, 'player.play', fn (): View => view('player.play', [
            'player' => $player,
            'room' => $player->room,
        ]));
    }

    public function result(Request $request, RoomReport $report, PlayService $play): View|RedirectResponse
    {
        $player = $request->attributes->get('player');

        return $this->showOrMove($player, 'player.result', function () use ($player, $report, $play): View
        {
            $review = $report->review($player);

            return view('player.result', [
                'player' => $player,
                'room' => $player->room,
                'review' => $review,
                'standing' => $play->standing($player),
                'averageSeconds' => $review->avg('response_ms') / 1000,
            ]);
        });
    }

    private function showOrMove(Player $player, string $requestedRoute, callable $page): View|RedirectResponse
    {
        $currentRoute = $this->currentRoute($player);

        return $currentRoute === $requestedRoute ? $page() : redirect()->route($currentRoute);
    }

    private function currentRoute(Player $player): string
    {
        if ($player->room->isWaiting())
        {
            return 'player.lobby';
        }

        return $player->finished || $player->room->isCompleted() ? 'player.result' : 'player.play';
    }
}
