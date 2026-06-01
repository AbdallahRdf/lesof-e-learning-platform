<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentAuditLog extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'payment_id',
        'from_status',
        'to_status',
        'actor_id',
        'action_description',
    ];

    protected $casts = [
        'from_status' => PaymentStatus::class,
        'to_status' => PaymentStatus::class
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
