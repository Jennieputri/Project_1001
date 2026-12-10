<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListingRequest;
use App\Http\Requests\RoomRequest;
use App\Models\QuestionTemplate;
use App\Models\Room;
use App\Services\RoomReport;
use App\Services\RoomService;
use Illuminate\Http\JsonResponse;

class RoomDataController extends Controller
{
    public function __construct(private RoomService $rooms) {}

    public function index(ListingRequest $request): JsonResponse
    {
        $page = Room::query()
            ->select(['id', 'template_id', 'room_code', 'title', 'question_count', 'seconds_per_question', 'status', 'created_at', 'created_by'])
            ->with(['template:id,name', 'creator:id,name'])
            ->withCount('players')
            ->when($request->validated('status'), fn ($query, $status) => $query->where('status', $status))
            ->when($request->searchPattern(), fn ($query, $pattern) => $query->where(
                fn ($match) => $match->whereLike('title', $pattern)->orWhereLike('room_code', $pattern)
            ))
            ->orderByDesc('id')
            ->paginate($request->length());

        return response()->json([
            'rows' => $page->getCollection()->map(fn (Room $room): array => [
                'code' => $room->room_code,
                'title' => $room->title,
                'template' => $room->template->name,
                'status' => $room->status->value,
                'status_label' => $room->status->label(),
                'question_count' => $room->question_count,
                'seconds' => $room->seconds_per_question,
                'player_count' => $room->players_count,
                'created_at' => $room->created_at->translatedFormat('j M Y, H.i'),
                'creator' => $room->creatorLabel(),
                'url' => route('admin.rooms.show', $room),
            ]),
            'page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'total' => $page->total(),
        ]);
    }

    public function store(RoomRequest $request): JsonResponse
    {
        $room = $this->rooms->open(
            QuestionTemplate::findOrFail($request->integer('template_id')),
            $request->validated('title'),
            $request->integer('question_count'),
            $request->integer('seconds_per_question'),
        );

        return response()->json(['redirect' => route('admin.rooms.show', $room)], 201);
    }

    public function start(Room $room): JsonResponse
    {
        $this->rooms->start($room);

        return response()->json(['redirect' => route('admin.rooms.show', $room)]);
    }

    public function finish(Room $room): JsonResponse
    {
        $this->rooms->finish($room);

        return response()->json(['redirect' => route('admin.rooms.show', $room)]);
    }

    public function destroy(Room $room): JsonResponse
    {
        $this->rooms->delete($room);

        return response()->json(['redirect' => route('admin.dashboard')]);
    }

    public function monitor(Room $room, RoomReport $report): JsonResponse
    {
        $players = $report->rankedPlayers($room);

        return response()->json([
            'status' => $room->status->value,
            'question_count' => $room->question_count,
            'summary' => $report->summary($players),
            'players' => $players,
            'questions' => $room->isWaiting() ? [] : $report->questionStats($room),
        ]);
    }
}
