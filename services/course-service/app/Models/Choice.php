<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;

class Choice extends Model implements Sortable
{
    use HasUuids, SortableTrait, HasFactory;

    protected $fillable = [
        'question_id',
        'choice_text',
        'is_correct',
        'order_index',
    ];

    public $sortable = [
        'order_column_name' => 'order_index'
    ];

    public function buildSortQuery()
    {
        return static::query()->where('question_id', $this->question_id);
    }

    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
            'order_index' => 'integer',
        ];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function attemptAnswers(): HasMany
    {
        return $this->hasMany(AttemptAnswer::class);
    }
}
