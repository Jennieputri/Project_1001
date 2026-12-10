<?php

namespace App\Http\Requests;

use App\Models\Question;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AnswerRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'position' => ['required', 'integer', 'min:1', 'max:'.config('quiz.question_count.maximum')],
            'option' => ['nullable', 'string', Rule::in(Question::OPTION_LETTERS)],
        ];
    }
}
