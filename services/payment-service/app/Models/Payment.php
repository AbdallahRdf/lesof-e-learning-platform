<?php

namespace App\Models;

use App\Casts\MoneyCast;
use App\Enums\PaymentMethodType;
use App\Enums\PaymentStatus;
use App\Enums\PurchasableType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Payment extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'user_id',
        'user_email',
        'user_first_name',
        'user_last_name',
        'purchasable_type',
        'purchasable_id',
        'purchasable_title',
        'purchasable_slug',
        'amount',
        'currency',
        'status',
        'payment_method_type',
        'payment_method_id'
    ];

    protected $casts = [
        'purchasable_type' => PurchasableType::class,
        'status' => PaymentStatus::class,
        'payment_method_type' => PaymentMethodType::class,
        'amount' => MoneyCast::class
    ];

    public function paymentAuditLogs(): HasMany
    {
        return $this->hasMany(PaymentAuditLog::class);
    }

    // Resolves dynamically to either BankTransfer or GatewayPayment instance
    public function payment_method(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'payment_method_type', 'payment_method_id');
    }
}
