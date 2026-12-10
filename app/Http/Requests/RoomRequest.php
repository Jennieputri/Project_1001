<?php

namespace App\Http\Requests;

use App\Models\QuestionTemplate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoomRequest extends FormRequest
{
    public function rules(): array
    {
        $count = config('quiz.question_count');

        return [
            'title' => ['required', 'string', 'min:3', 'max:80'],
            'template_id' => ['required', 'integer', Rule::exists(QuestionTemplate::class, 'id')->withoutTrashed('archived_at')],
            'question_count' => ['required', 'integer', "between:{$count['minimum']},{$count['maximum']}"],
            'seconds_per_question' => ['required', 'integer', Rule::in(config('quiz.seconds_choices'))],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul sesi',
            'template_id' => 'template soal',
            'question_count' => 'jumlah soal',
            'seconds_per_question' => 'waktu per soal',
        ];
    }
}
