<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['room_id', 'participant_token', 'participant_name', 'score', 'points', 'current_streak', 'best_streak', 'question_started_ms', 'finished'])]
#[Hidden(['participant_token'])]
class Player extends Model
{
    use HasFactory;

    const CREATED_AT = 'joined_at';

    const UPDATED_AT = null;

    protected $table = 'lobby_players';

    protected $attributes = [
        'score' => 0,
        'points' => 0,
        'current_streak' => 0,
        'best_streak' => 0,
        'finished' => false,
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class, 'participant_id');
    }

    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'points' => 'integer',
            'current_streak' => 'integer',
            'best_streak' => 'integer',
            'question_started_ms' => 'integer',
            'finished' => 'boolean',
        ];
    }
}
