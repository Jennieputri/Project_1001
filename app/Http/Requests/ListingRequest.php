<?php

namespace App\Http\Requests;

use App\Enums\RoomStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListingRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1', 'max:10000'],
            'length' => ['sometimes', 'integer', 'between:1,100'],
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(RoomStatus::class)],
        ];
    }

    public function length(): int
    {
        return $this->integer('length', 10);
    }

    public function searchPattern(): ?string
    {
        $search = $this->string('search')->trim()->toString();

        return $search === '' ? null : '%'.addcslashes($search, '%_\\').'%';
    }
}
