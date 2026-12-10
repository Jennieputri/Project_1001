<?php

namespace App\Models;

use App\Support\RecordsCreator;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['question', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_option', 'explanation'])]
class Question extends Model
{
    use HasFactory, RecordsCreator, SoftDeletes;

    const UPDATED_AT = null;

    const DELETED_AT = 'archived_at';

    const OPTION_LETTERS = ['A', 'B', 'C', 'D'];

    protected $table = 'quiz_bank';

    public function template(): BelongsTo
    {
        return $this->belongsTo(QuestionTemplate::class, 'template_id');
    }

    public function options(): array
    {
        return [
            'A' => $this->option_a,
            'B' => $this->option_b,
            'C' => $this->option_c,
            'D' => $this->option_d,
        ];
    }
}
