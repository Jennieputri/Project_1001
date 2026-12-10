<?php

namespace App\Models;

use App\Enums\RoomStatus;
use App\Support\RecordsCreator;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['room_code', 'title', 'question_count', 'seconds_per_question', 'status', 'started_at', 'finished_at'])]
class Room extends Model
{
    use HasFactory, RecordsCreator;

    const UPDATED_AT = null;

    protected $table = 'game_rooms';

    protected $attributes = [
        'status' => 'waiting',
    ];

    public function getRouteKeyName(): string
    {
        return 'room_code';
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(QuestionTemplate::class, 'template_id')->withTrashed();
    }

    public function players(): HasMany
    {
        return $this->hasMany(Player::class, 'room_id');
    }

    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'room_questions', 'room_id', 'question_id')
            ->withTrashed()
            ->withPivot('position')
            ->orderByPivot('position');
    }

    public function isWaiting(): bool
    {
        return $this->status === RoomStatus::Waiting;
    }

    public function isStarted(): bool
    {
        return $this->status === RoomStatus::Started;
    }

    public function isCompleted(): bool
    {
        return $this->status === RoomStatus::Completed;
    }

    protected function casts(): array
    {
        return [
            'status' => RoomStatus::class,
            'question_count' => 'integer',
            'seconds_per_question' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }
}
