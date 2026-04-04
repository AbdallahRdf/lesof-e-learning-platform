<?php

namespace App\Enums;

enum TerminationReason: string
{
    case LOGOUT = 'logout';
    case EXPIRED = 'expired';
    case FORCED_LOGIN = 'forced_login';
    case ADMIN_REVOKE = 'admin_revoke';
    case OVERWRITTEN = 'overwritten'; // a user logs in over an existing, valid session on the same device
}
