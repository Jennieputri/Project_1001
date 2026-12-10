<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

trait RecordsCreator
{
    public static function bootRecordsCreator(): void
    {
        static::creating(function (Model $content): void
        {
            $content->created_by ??= Auth::id();
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function creatorLabel(): string
    {
        return $this->creator ? "Dibuat oleh {$this->creator->name}" : 'Pembuat tidak tercatat';
    }
}
