<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class GatewayPayment extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'provider_name',
        'provider_transaction_id',
        'client_secret',
        'raw_response_payload'
    ];

    protected $casts = [
        'raw_response_payload' => 'array'
    ];

    public function payment(): MorphOne
    {
        return $this->morphOne(Payment::class, 'payment_method');
    }
}
