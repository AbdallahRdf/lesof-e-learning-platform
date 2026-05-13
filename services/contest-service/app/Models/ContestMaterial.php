<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;

class ContestMaterial extends Model implements Sortable
{
    use HasUuids, SortableTrait, HasFactory;

    protected $fillable = [
        'contest_id',
        'title',
        'file_path',
        'original_filename',
        'file_size',
        'order_index',
    ];

    public $sortable = [
        'order_column_name' => 'order_index'
    ];

    public function buildSortQuery()
    {
        return static::query()->where('contest_id', $this->contest_id);
    }

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'order_index' => 'integer',
        ];
    }

    public function contest(): BelongsTo
    {
        return $this->belongsTo(Contest::class);
    }
}
