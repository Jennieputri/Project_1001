<?php

namespace App\Http\Requests;

use App\Models\Question;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuestionRequest extends FormRequest
{
    public function rules(): array
    {
        $option = ['required', 'string', 'max:200'];

        return [
            'question' => ['required', 'string', 'min:5', 'max:500'],
            'option_a' => [...$option, 'different:option_b', 'different:option_c', 'different:option_d'],
            'option_b' => [...$option, 'different:option_c', 'different:option_d'],
            'option_c' => [...$option, 'different:option_d'],
            'option_d' => $option,
            'correct_option' => ['required', 'string', Rule::in(Question::OPTION_LETTERS)],
            'explanation' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'question' => 'pertanyaan',
            'option_a' => 'pilihan A',
            'option_b' => 'pilihan B',
            'option_c' => 'pilihan C',
            'option_d' => 'pilihan D',
            'correct_option' => 'jawaban benar',
            'explanation' => 'penjelasan',
        ];
    }
}
