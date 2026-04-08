<?php

namespace App\Services\Session;

use App\Models\Account;
use App\Enums\Role;
use App\Contracts\SessionManagerInterface;
use App\Services\Session\Strategies\MultiDeviceSessionManager;
use App\Services\Session\Strategies\StrictSessionManager;
use Exception;

/**
 * Resolves the appropriate session management strategy for a given account.
 *
 * Returns StrictSessionManager for standard users (single-device enforcement)
 * and MultiDeviceSessionManager for admins (concurrent sessions allowed).
 * Both strategies implement SessionManagerInterface.
 */
class SessionManagerFactory
{
    public function __construct(
        private StrictSessionManager $strictManager,
        private MultiDeviceSessionManager $multiDeviceManager,
    ) {
    }

    /**
     * Returns the session manager appropriate for the account's role.
     *
     * @param  Account $account The account whose role determines the strategy.
     * @return SessionManagerInterface
     *
     * @throws Exception If the account's role is not handled by any strategy.
     */
    public function make(Account $account): SessionManagerInterface
    {
        return match ($account->role) {
            Role::ADMIN->value => $this->multiDeviceManager,
            Role::USER->value => $this->strictManager,
            default => throw new Exception("Unhandled role: {$account->role}", 500),
        };
    }
}