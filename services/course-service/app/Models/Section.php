<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;
class Section extends Model implements Sortable
{
    use HasFactory, HasUuids, SortableTrait;

    protected $fillable = [
        'course_id',
        'title',
        'order_index',
    ];

    public $sortable = [
        'order_column_name' => 'order_index'
    ];

    public function buildSortQuery()
    {
        return static::query()->where('course_id', $this->course_id);
    }

    protected function casts(): array
    {
        return [
            'order_index' => 'integer',
        ];
    }

    protected static function booted()
    {
        static::addGlobalScope('active_course', function ($builder) {
            $builder->whereHas('course');
        });
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class);
    }
}
