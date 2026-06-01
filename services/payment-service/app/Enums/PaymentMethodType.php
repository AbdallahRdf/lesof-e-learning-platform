<?php

namespace App\Enums;

enum PaymentMethodType: string
{
    case GATEWAY_PAYMENT = 'GATEWAY_PAYMENT';
    case BANK_TRANSFER = 'BANK_TRANSFER';
}
