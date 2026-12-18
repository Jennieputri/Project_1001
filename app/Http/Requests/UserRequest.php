<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $isCreating = $this->route('user') === null;

        return [
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'username' => $isCreating
                ? ['required', 'alpha_dash:ascii', 'max:50', Rule::unique('users', 'username')]
                : ['exclude'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => [$isCreating ? 'required' : 'nullable', 'string', 'min:12', 'max:72'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama',
            'username' => 'username',
            'role' => 'peran',
            'password' => 'password',
        ];
    }

    /**
     * @return array{name: string, role: string, username?: string, password?: string}
     */
    public function userData(): array
    {
        return array_filter($this->validated(), fn (mixed $value): bool => $value !== null && $value !== '');
    }
}
