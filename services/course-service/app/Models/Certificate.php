<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Certificate extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = [
        'enrollment_id',
        'user_id',
        'issued_at',
        'certificate_code',
        'score',
        'first_name_snapshot',
        'last_name_snapshot',
        'course_title_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'score' => 'integer',
        ];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }
}
