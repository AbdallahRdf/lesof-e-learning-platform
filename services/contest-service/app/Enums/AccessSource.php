<?php

namespace App\Enums;

enum AccessSource: string
{
    case PAYMENT = 'payment';        // user paid via Stripe or bank transfer
    case ADMIN_MANUAL = 'admin_manual';   // admin granted access directly
}
