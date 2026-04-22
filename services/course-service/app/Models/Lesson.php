<?php

namespace App\Models;

use App\Enums\ResourceType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;

class Lesson extends Model implements Sortable
{
    use HasFactory, HasUuids, SortableTrait;

    protected $fillable = [
        'section_id',
        'title',
        'duration',
        'resource_type',
        'resource_url',
        'order_index',
        'is_trial_available',
    ];

    public $sortable = [
        'order_column_name' => 'order_index'
    ];

    public function buildSortQuery()
    {
        return static::query()->where('section_id', $this->section_id);
    }

    protected function casts(): array
    {
        return [
            'resource_type' => ResourceType::class,
            'duration' => 'integer',
            'order_index' => 'integer',
            'is_trial_available' => 'boolean',
        ];
    }

    protected static function booted()
    {
        static::addGlobalScope('active_parent', function ($builder) {
            // Only return lessons if the parent course is NOT soft-deleted
            $builder->whereHas('section.course');
        });
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function lessonProgress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }
}
