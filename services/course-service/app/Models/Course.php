<?php

namespace App\Models;

use App\Casts\MoneyCast;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Course extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'summary',
        'description',
        'requirements',
        'skills',
        'tags',
        'cover_image',
        'duration',
        'price',
        'is_premium',
        'has_trial',
        'is_published'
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
            'is_published' => 'boolean',
        ];
    }

    public function getRouteKeyName()
    {
        return 'slug';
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

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function finalTest(): HasOne
    {
        return $this->hasOne(CourseFinalTest::class);
    }
}
