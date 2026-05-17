<?php

namespace App\Models;

use App\Casts\MoneyCast;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Contest extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'summary',
        'description',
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
        'is_published'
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
            'is_published' => 'boolean',
        ];
    }

    /**
     * Unified filtering strategy across public and admin catalog spaces.
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, function ($q, $search) {
                $searchLower = strtolower($search);

                $q->where(function ($sub) use ($searchLower) {
                    $sub->whereRaw('LOWER(title) LIKE ?', ["%{$searchLower}%"])
                        ->orWhereRaw('LOWER(summary) LIKE ?', ["%{$searchLower}%"]);
                });
            })
            ->when($filters['tags'] ?? null, function ($q, $tags) {
                $tagsArray = is_array($tags) ? $tags : explode(',', $tags);

                $q->where(function ($sub) use ($tagsArray) {
                    foreach ($tagsArray as $tag) {
                        $tagClean = trim(strtolower($tag));
                        if (!empty($tagClean)) {
                            $sub->whereJsonContains('tags', $tagClean);
                        }
                    }
                });
            });
    }

    protected function tags(): Attribute
    {
        return Attribute::make(
            set: function ($value) {
                // Normalize data if passed as string (from arrays/seeders) or array
                $array = is_array($value) ? $value : json_decode($value, true) ?? [];
                return json_encode(array_map('strtolower', array_map('trim', $array)));
            }
        );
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
