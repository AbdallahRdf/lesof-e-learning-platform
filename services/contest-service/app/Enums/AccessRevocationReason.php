<?php

namespace App\Enums;

enum AccessRevocationReason: string
{
    case ADMIN_REVOKED = 'admin_revoked';
    case PAYMENT_REFUNDED = 'payment_refunded';
}
