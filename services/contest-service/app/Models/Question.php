<?php

namespace App\Models;

use App\Enums\QuestionType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;

class Question extends Model implements Sortable
{
    use HasUuids, SortableTrait, HasFactory;

    protected $fillable = [
        'contest_id',
        'question_text',
        'weight',
        'is_trial_available',
        'question_type',
        'order_index',
    ];

    protected $attributes = [
        'weight' => 1,
        'is_trial_available' => false,
    ];

    public $sortable = [
        'order_column_name' => 'order_index'
    ];

    public function buildSortQuery()
    {
        return static::query()->where('contest_id', $this->contest_id);
    }

    protected function casts(): array
    {
        return [
            'weight' => 'integer',
            'is_trial_available' => 'boolean',
            'order_index' => 'integer',
            'question_type' => QuestionType::class,
        ];
    }

    public function contest(): BelongsTo
    {
        return $this->belongsTo(Contest::class);
    }

    public function choices(): HasMany
    {
        return $this->hasMany(Choice::class);
    }

    public function attemptAnswers(): HasMany
    {
        return $this->hasMany(AttemptAnswer::class);
    }
}
