<?php

namespace App\Models;

use App\Casts\MoneyCast;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'summary',
        'description',
        'subject',
        'requirements',
        'skills',
        'tags',
        'cover_image',
        'duration',
        'price',
        'is_premium',
        'has_trial',
    ];

    protected function casts(): array
    {
        return [
            'requirements' => 'array',
            'skills' => 'array',
            'tags' => 'array',
            'duration' => 'integer',
            'price' => MoneyCast::class,
            'is_premium' => 'boolean',
            'has_trial' => 'boolean',
        ];
    }

    public function getRouteKeyName()
    {
        return 'slug';
    }

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function courseAccesses(): HasMany
    {
        return $this->hasMany(CourseAccess::class);
    }

    public function finalTest(): HasOne
    {
        return $this->hasOne(CourseFinalTest::class);
    }
}
