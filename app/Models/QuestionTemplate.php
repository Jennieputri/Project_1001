<?php

namespace App\Models;

use App\Support\RecordsCreator;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name'])]
class QuestionTemplate extends Model
{
    use HasFactory, RecordsCreator, SoftDeletes;

    const UPDATED_AT = null;

    const DELETED_AT = 'archived_at';

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'template_id');
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class, 'template_id');
    }
}
