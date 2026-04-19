<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    use HasUuids;

    protected $fillable = [
        'test_id',
        'question_text',
        'weight',
        'order_index',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'integer',
            'order_index' => 'integer',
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

    public function testAnswers(): HasMany
    {
        return $this->hasMany(TestAnswer::class);
    }
}
