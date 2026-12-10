<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RoomStatus;
use App\Exceptions\QuizRuleViolation;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListingRequest;
use App\Http\Requests\QuestionTemplateRequest;
use App\Models\QuestionTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class QuestionTemplateController extends Controller
{
    public function page(): View
    {
        return view('admin.templates');
    }

    public function index(ListingRequest $request): JsonResponse
    {
        $page = QuestionTemplate::query()
            ->select(['id', 'name', 'created_by'])
            ->with('creator:id,name')
            ->withCount(['questions', 'rooms'])
            ->when($request->searchPattern(), fn ($query, $pattern) => $query->whereLike('name', $pattern))
            ->orderByDesc('id')
            ->paginate($request->length());

        return response()->json([
            'rows' => $page->getCollection()->map(fn (QuestionTemplate $template): array => [
                'id' => $template->id,
                'name' => $template->name,
                'creator' => $template->creatorLabel(),
                'question_count' => $template->questions_count,
                'room_count' => $template->rooms_count,
                'url' => route('admin.templates.show', $template),
                'use_url' => route('admin.dashboard', ['template' => $template->id]),
            ]),
            'page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'total' => $page->total(),
        ]);
    }

    public function store(QuestionTemplateRequest $request): JsonResponse
    {
        $template = QuestionTemplate::create($request->validated());

        return response()->json(['redirect' => route('admin.templates.show', $template)], 201);
    }

    public function update(QuestionTemplateRequest $request, QuestionTemplate $template): JsonResponse
    {
        $template->update($request->validated());

        return response()->json(['message' => 'Nama template disimpan.']);
    }

    public function destroy(QuestionTemplate $template): JsonResponse
    {
        $waitingRooms = $template->rooms()->where('status', RoomStatus::Waiting)->count();

        if ($waitingRooms > 0)
        {
            throw new QuizRuleViolation("Template ini masih dipakai {$waitingRooms} room yang menunggu. Mulai atau hapus room itu dulu.");
        }

        $template->delete();

        return response()->json(['message' => 'Template diarsipkan. Hasil room lama tetap utuh.']);
    }
}
