<?php

namespace App\Services\Session;

use App\Models\Account;
use App\Enums\TerminationReason;
use App\Contracts\SessionManagerInterface;

/**
 * Abstract base class for session management strategies.
 */
abstract class AbstractSessionManager implements SessionManagerInterface
{
    /**
     * Closes the session history record.
     *
     * @param Account $account
     * @param string $sessionId
     * @param TerminationReason $reason
     * @return void
     */
    protected function closeHistoryRecord(Account $account, string $sessionId, TerminationReason $reason): void
    {
        $account->loginHistory()
            ->where('session_id', $sessionId)
            ->update([
                'logout_at' => now(),
                'termination_reason' => $reason->value,
            ]);
    }

    /**
     * Creates a new session history record.
     *
     * @param Account $account
     * @param string $sessionId
     * @return void
     */
    protected function createHistoryRecord(Account $account, string $sessionId): void
    {
        $account->loginHistory()->create([
            'session_id' => $sessionId,
            'ip_address' => request()->ip(),
            'device_info' => request()->userAgent(),
        ]);
    }

    abstract public function invalidateOldSessions(Account $account, ?string $oldRefreshToken): void;

    abstract public function startNewSession(Account $account): string;
}