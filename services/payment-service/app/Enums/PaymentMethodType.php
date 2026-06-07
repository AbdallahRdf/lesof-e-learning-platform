<?php

namespace App\Enums;

enum PaymentMethodType: string
{
    case GATEWAY_PAYMENT = 'gateway_payment';
    case BANK_TRANSFER = 'bank_transfer';
}
