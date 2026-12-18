<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Fillable(['name', 'username', 'password', 'role'])]
#[Hidden(['password'])]
class User extends Authenticatable
{
    use HasFactory;

    const UPDATED_AT = null;

    protected $rememberTokenName = '';

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }
}
