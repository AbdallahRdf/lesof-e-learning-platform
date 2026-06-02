<?php

namespace App\Providers;

use App\Enums\PaymentMethodType;
use App\Models\BankTransfer;
use App\Models\GatewayPayment;
use Illuminate\Support\ServiceProvider;
use Illuminate\Database\Eloquent\Relations\Relation;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Relation::morphMap([
            PaymentMethodType::BANK_TRANSFER->value => BankTransfer::class,
            PaymentMethodType::GATEWAY_PAYMENT->value => GatewayPayment::class,
        ]);
    }
}
