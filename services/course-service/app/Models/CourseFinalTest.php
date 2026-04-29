<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseFinalTest extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = [
        'course_id',
        'duration',
        'max_retries',
        'passing_score',
    ];

    protected function casts(): array
    {
        return [
            'duration' => 'integer',
            'max_retries' => 'integer',
            'passing_score' => 'integer',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'test_id');
    }

    public function testAttempts(): HasMany
    {
        return $this->hasMany(TestAttempt::class, 'test_id');
    }
}
