<?php

namespace App\Contracts;

use App\Models\Account;

/**
 * Defines the contract for handling session lifecycle events.
 */
interface SessionManagerInterface
{
    /**
     * Terminates previous sessions based on role-specific concurrency rules.
     *
     * @param Account $account The user account.
     * @param string|null $oldRefreshToken The token provided in the current request, if any.
     * @return void
     */
    public function invalidateOldSessions(Account $account, ?string $oldRefreshToken): void;

    /**
     * Initializes a new session in the database (and cache, if applicable).
     *
     * @param Account $account The user account.
     * @return string The newly generated UUID7 session ID.
     */
    public function startNewSession(Account $account): string;
}