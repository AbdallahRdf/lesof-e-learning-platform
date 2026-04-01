<?php

namespace App\Enums;

enum TerminationReason: string
{
    case LOGOUT = 'logout';
    case EXPIRED = 'expired';
    case FORCED_LOGIN = 'forced_login';
    case ADMIN_REVOKE = 'admin_revoke';
}
