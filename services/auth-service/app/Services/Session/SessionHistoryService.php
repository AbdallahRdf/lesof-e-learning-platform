<?php

namespace App\Services\Session;

use App\Models\Account;
use App\Enums\TerminationReason;

/**
 * Service to handle session history operations.
 */
class SessionHistoryService
{
    /**
     * Creates a new session history record.
     *
     * @param Account $account
     * @param string $sessionId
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
     * Closes the session history record.
     *
     * @param Account $account
     * @param string $sessionId
     * @param TerminationReason $reason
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
}