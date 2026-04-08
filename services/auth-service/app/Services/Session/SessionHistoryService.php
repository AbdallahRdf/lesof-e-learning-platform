<?php

namespace App\Services\Session;

use App\Models\Account;
use App\Enums\TerminationReason;

/**
 * Manages login history records for auditing and session tracking.
 *
 * Creates a record on session start and closes it on session termination,
 * capturing the reason for termination (logout, forced login, overwritten...).
 */
class SessionHistoryService
{
    /**
     * Opens a new login history record for the given session.
     *
     * Captures the client IP address and user agent from the current request.
     * Called at the start of every login and registration flow.
     *
     * @param  Account $account   The account starting the session.
     * @param  string  $sessionId The session ID generated for this login.
     * @return void
     */
    public function createRecord(Account $account, string $sessionId): void
    {
        $account->loginHistory()->create([
            'session_id' => $sessionId,
            'ip_address' => request()->ip(),
            'device_info' => request()->userAgent(),
        ]);
    }

    /**
     * Closes an open login history record with a termination timestamp and reason.
     *
     * Only updates records where logout_at is null — idempotent if the record
     * is already closed.
     *
     * @param  Account            $account   The account whose session is ending.
     * @param  string             $sessionId The session ID to close.
     * @param  TerminationReason  $reason    Why the session ended (LOGOUT, FORCED_LOGIN, OVERWRITTEN).
     * @return void
     */
    public function closeRecord(Account $account, string $sessionId, TerminationReason $reason): void
    {
        $account->loginHistory()
            ->where('session_id', $sessionId)
            ->whereNull('logout_at')
            ->update([
                'logout_at' => now(),
                'termination_reason' => $reason->value,
            ]);
    }

    /**
     * Closes all the open login history records for a user with a termination timestamp and reason
     * 
     * @param Account $account The account whose sessions are ending.
     * @param TerminationReason $reason The reason for termination.
     * @return void
     */
    public function closeAllOpenRecords(Account $account, TerminationReason $reason): void
    {
        $account->loginHistory()
            ->whereNull('logout_at')
            ->update([
                'logout_at' => now(),
                'termination_reason' => $reason->value,
            ]);
    }
}