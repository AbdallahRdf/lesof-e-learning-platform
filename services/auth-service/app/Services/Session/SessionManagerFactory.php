<?php

namespace App\Services\Session;

use App\Models\Account;
use App\Enums\Role;
use App\Contracts\SessionManagerInterface;
use App\Services\Session\MultiDeviceSessionManager;
use Exception;

/**
 * Resolves the appropriate session strategy based on the account's role.
 */
class SessionManagerFactory
{
    /**
     * Instantiates a session manager tailored to the user's concurrency limits.
     *
     * @param Account $account
     * @return SessionManagerInterface
     * @throws Exception If the account role is undefined or unhandled.
     */
    public function make(Account $account): SessionManagerInterface
    {
        return match ($account->role) {
            Role::ADMIN->value => app(MultiDeviceSessionManager::class),
            Role::USER->value => app(StrictSessionManager::class),
            default => throw new Exception("Unhandled role: {$account->role}", 500),
        };
    }
}