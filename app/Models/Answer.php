<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['participant_id', 'question_id', 'selected_option', 'is_correct', 'points_awarded', 'response_ms'])]
class Answer extends Model
{
    const CREATED_AT = 'answered_at';

    const UPDATED_AT = null;

    protected $table = 'lobby_answers';

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class, 'question_id')->withTrashed();
    }

    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
            'points_awarded' => 'integer',
            'response_ms' => 'integer',
        ];
    }
}
