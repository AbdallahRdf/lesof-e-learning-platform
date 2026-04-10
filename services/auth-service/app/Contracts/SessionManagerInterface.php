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
     * @param string $sessionId
     * @param  string  $metadata  JSON encoded metadata (IP, User Agent, Timestamp).
     * @return void
     */
    public function startNewSession(Account $account, string $sessionId, string $metadata): void;

    /**
     * Terminates the current session by deleting the refresh token from the database, 
     * closing the history record, and removing the session from Redis if applicable.
     * @param Account $account
     * @param string $sessionId
     * @return void
     */
    public function terminateSession(Account $account, string $sessionId): void;

    /**
     * Forcibly terminates all active sessions for an account.
     * Used by password reset and account deactivation flows.
     *
     * @param Account $account The account whose sessions are to be terminated.
     * @return void
     */
    public function terminateAllSessions(Account $account): void;
}