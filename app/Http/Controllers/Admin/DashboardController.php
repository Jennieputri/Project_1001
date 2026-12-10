<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RoomStatus;
use App\Http\Controllers\Controller;
use App\Models\QuestionTemplate;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $roomTotals = Room::toBase()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.dashboard', [
            'statuses' => RoomStatus::cases(),
            'roomTotals' => $roomTotals,
            'templates' => QuestionTemplate::query()->select(['id', 'name'])->withCount('questions')->orderBy('name')->get(),
            'selectedTemplateId' => $request->integer('template'),
            'countLimits' => config('quiz.question_count'),
            'secondsChoices' => config('quiz.seconds_choices'),
            'defaultSeconds' => config('quiz.default_seconds'),
        ]);
    }
}
