<?php

namespace App\Models;

use App\Casts\MoneyCast;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contest extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'summary',
        'description',
        'subject',
        'requirements',
        'covered_topics',
        'tags',
        'cover_image',
        'duration',
        'max_retries',
        'passing_score',
        'price',
        'is_premium',
        'has_trial',
    ];

    protected function casts(): array
    {
        return [
            'requirements' => 'array',
            'covered_topics' => 'array',
            'tags' => 'array',
            'duration' => 'integer',
            'max_retries' => 'integer',
            'passing_score' => 'integer',
            'price' => MoneyCast::class,
            'is_premium' => 'boolean',
            'has_trial' => 'boolean',
        ];
    }

    public function getRouteKeyName()
    {
        return 'slug';
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    public function materials(): HasMany
    {
        return $this->hasMany(ContestMaterial::class);
    }

    public function accesses(): HasMany
    {
        return $this->hasMany(ContestAccess::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ContestAttempt::class);
    }
}
