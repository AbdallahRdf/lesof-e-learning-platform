<?php

namespace App\Models;

use App\Enums\EnrollmentSource;
use App\Enums\EnrollmentTerminationReason;
use App\Enums\EnrollmentType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Enrollment extends Model
{
    use HasUuids, SoftDeletes, HasFactory;

    protected $fillable = [
        'user_id',
        'course_id',
        'enrollment_type',
        'source',
        'source_reference_id',
        'enrolled_at',
        'completed_at',
        'termination_reason',
        'revoked_by'
    ];

    protected function casts(): array
    {
        return [
            'enrollment_type' => EnrollmentType::class,
            'source' => EnrollmentSource::class,
            'enrolled_at' => 'datetime',
            'completed_at' => 'datetime',
            'termination_reason' => EnrollmentTerminationReason::class,
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function lessonProgress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    public function certificate(): HasOne
    {
        return $this->hasOne(Certificate::class);
    }

    public function testAttempts(): HasMany
    {
        return $this->hasMany(TestAttempt::class);
    }
}
