<?php

namespace App\Models;

use App\Enums\AccessRevocationReason;
use App\Enums\AccessSource;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContestAccess extends Model
{
    use HasUuids, SoftDeletes, HasFactory;

    protected $fillable = [
        'user_id',
        'contest_id',
        'source',
        'source_reference_id',
        'granted_at',
        'revoked_at',
        'revocation_reason',
        'revoked_by'
    ];

    protected function casts(): array
    {
        return [
            'source' => AccessSource::class,
            'granted_at' => 'datetime',
            'revoked_at' => 'datetime',
            'revocation_reason' => AccessRevocationReason::class,
        ];
    }

    public function contest(): BelongsTo
    {
        return $this->belongsTo(Contest::class);
    }
}
