<?php

namespace App\Http\Requests;

use App\Models\QuestionTemplate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuestionTemplateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'min:3',
                'max:80',
                Rule::unique(QuestionTemplate::class)->ignore($this->route('template'))->withoutTrashed('archived_at'),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama template',
        ];
    }
}
