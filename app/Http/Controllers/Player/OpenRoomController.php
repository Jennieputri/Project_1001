<?php

namespace App\Http\Controllers\Player;

use App\Http\Controllers\Controller;
use App\Services\OpenRooms;
use Illuminate\Http\JsonResponse;

class OpenRoomController extends Controller
{
    public function __invoke(OpenRooms $openRooms): JsonResponse
    {
        return response()->json($openRooms->latest());
    }
}
