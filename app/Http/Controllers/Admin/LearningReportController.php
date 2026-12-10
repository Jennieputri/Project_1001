<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\LearningReportRequest;
use App\Models\QuestionTemplate;
use App\Services\LearningReport;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class LearningReportController extends Controller
{
    public function page(): View
    {
        return view('admin.report', [
            'templates' => QuestionTemplate::query()->select(['id', 'name'])->withTrashed()->orderBy('name')->get(),
            'longestDays' => config('quiz.report.longest_days'),
        ]);
    }

    public function show(LearningReportRequest $request, LearningReport $report): JsonResponse
    {
        return response()->json($report->build($request->from(), $request->until(), $request->templateId()));
    }
}
