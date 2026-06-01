<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
}
