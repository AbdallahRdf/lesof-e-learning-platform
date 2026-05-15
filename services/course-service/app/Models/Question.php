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
        'test_id',
        'question_text',
        'weight',
        'question_type',
        'order_index',
    ];
    protected $attributes = [
        'weight' => 1,
    ];
    public $sortable = [
        'order_column_name' => 'order_index'
    ];

    public function buildSortQuery()
    {
        return static::query()->where('test_id', $this->test_id);
    }

    protected function casts(): array
    {
        return [
            'weight' => 'integer',
            'order_index' => 'integer',
            'question_type' => QuestionType::class
        ];
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(CourseFinalTest::class, 'test_id');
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
