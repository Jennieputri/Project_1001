<?php

namespace App\Http\Controllers\Player;

use App\Http\Controllers\Controller;
use App\Http\Requests\AnswerRequest;
use App\Services\PlayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlayDataController extends Controller
{
    public function __construct(private PlayService $play) {}

    public function lobby(Request $request): JsonResponse
    {
        $room = $request->attributes->get('player')->room;

        return response()->json([
            'status' => $room->status->value,
            'players' => $room->players()->orderBy('id')->pluck('participant_name'),
        ]);
    }

    public function question(Request $request): JsonResponse
    {
        return response()->json($this->play->serveQuestion($request->attributes->get('player')));
    }

    public function answer(AnswerRequest $request): JsonResponse
    {
        return response()->json($this->play->answer(
            $request->attributes->get('player'),
            $request->integer('position'),
            $request->validated('option'),
        ));
    }

    public function standing(Request $request): JsonResponse
    {
        $player = $request->attributes->get('player');

        return response()->json([
            'room_status' => $player->room->status->value,
            'points' => $player->points,
            ...$this->play->standing($player),
        ]);
    }
}
