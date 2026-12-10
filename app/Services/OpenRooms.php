<?php

namespace App\Services;

use App\Enums\RoomStatus;
use App\Models\Room;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

class OpenRooms
{
    const CACHE_KEY = 'open-rooms';

    public function latest(): array
    {
        return Cache::remember(self::CACHE_KEY, config('quiz.open_rooms.cache_seconds'), fn (): array => [
            'total' => $this->joinableRooms()->count(),
            'rooms' => $this->joinableRooms()
                ->select(['id', 'room_code', 'title', 'question_count', 'seconds_per_question', 'created_at'])
                ->withCount('players')
                ->orderByDesc('id')
                ->limit(config('quiz.open_rooms.shown'))
                ->get()
                ->map(fn (Room $room): array => [
                    'code' => $room->room_code,
                    'title' => $room->title,
                    'question_count' => $room->question_count,
                    'seconds' => $room->seconds_per_question,
                    'player_count' => $room->players_count,
                    'opened' => $room->created_at->diffForHumans(),
                ])
                ->all(),
        ]);
    }

    private function joinableRooms(): Builder
    {
        return Room::query()
            ->where('status', RoomStatus::Waiting)
            ->has('players', '<', config('quiz.maximum_players'));
    }
}
