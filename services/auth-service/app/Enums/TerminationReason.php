<?php

namespace App\Enums;

enum TerminationReason: string
{
    case LOGOUT = 'logout'; // user logs out
    case EXPIRED = 'expired'; // refresh token expired
    case FORCED_LOGIN = 'forced_login'; // user logs in over an existing, valid session on a different device
    case ADMIN_REVOKE = 'admin_revoke'; // admin revokes the session
    case OVERWRITTEN = 'overwritten'; // a user logs in over an existing, valid session on the same device
    case PASSWORD_RESET = 'password_reset';
    case ACCOUNT_DEACTIVATION = 'account_deactivation';
    case ACCOUNT_DELETION = 'account_deletion';
}
