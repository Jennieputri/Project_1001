<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListingRequest;
use App\Http\Requests\QuestionRequest;
use App\Models\Question;
use App\Models\QuestionTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class QuestionController extends Controller
{
    public function page(QuestionTemplate $template): View
    {
        return view('admin.questions', ['template' => $template, 'letters' => Question::OPTION_LETTERS]);
    }

    public function index(ListingRequest $request, QuestionTemplate $template): JsonResponse
    {
        $page = $template->questions()
            ->select(['id', 'question', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_option', 'explanation', 'created_by'])
            ->with('creator:id,name')
            ->when($request->searchPattern(), fn ($query, $pattern) => $query->whereLike('question', $pattern))
            ->orderByDesc('id')
            ->paginate($request->length());

        return response()->json([
            'rows' => $page->getCollection()->map(fn (Question $question): array => [
                ...$question->only(['id', 'question', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_option', 'explanation']),
                'creator' => $question->creatorLabel(),
            ]),
            'page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'total' => $page->total(),
        ]);
    }

    public function store(QuestionRequest $request, QuestionTemplate $template): JsonResponse
    {
        $template->questions()->create($request->validated());

        return response()->json(['message' => 'Soal ditambahkan.'], 201);
    }

    public function update(QuestionRequest $request, Question $question): JsonResponse
    {
        $question->update($request->validated());

        return response()->json(['message' => 'Perubahan soal disimpan.']);
    }

    public function destroy(Question $question): JsonResponse
    {
        $question->delete();

        return response()->json(['message' => 'Soal diarsipkan. Hasil room lama tetap utuh.']);
    }
}
