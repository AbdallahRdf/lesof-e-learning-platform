<?php

namespace App\Enums;

enum EnrollmentTerminationReason: string
{
    case USER_UNENROLLED = 'user_unenrolled';
    case ADMIN_REVOKED = 'admin_revoked';
    case PAYMENT_REFUNDED = 'payment_refunded';
}
