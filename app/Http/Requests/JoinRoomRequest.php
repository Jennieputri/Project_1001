<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class JoinRoomRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'regex:/^[0-9]{6,7}$/'],
            'name' => ['required', 'string', 'min:2', 'max:60', "regex:/^[\\pL\\pM\\pN .,'()\\/-]+$/u"],
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex' => 'Kode room terdiri dari 6 atau 7 angka.',
            'name.regex' => 'Nama hanya boleh berisi huruf, angka, spasi, dan tanda baca umum.',
        ];
    }

    public function attributes(): array
    {
        return ['code' => 'kode room', 'name' => 'nama'];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => is_string($this->code) ? preg_replace('/\s+/', '', $this->code) : $this->code,
            'name' => is_string($this->name) ? Str::squish($this->name) : $this->name,
        ]);
    }
}
