<?php

namespace App\Services\Session;

use App\Contracts\SessionManagerInterface;
use App\Enums\TerminationReason;
use App\Models\Account;
use Str;

/**
 * Allows multiple concurrent sessions.
 * Only invalidates the specific token provided during the request.
 */
class MultiDeviceSessionManager implements SessionManagerInterface
{
    public function __construct(
        protected SessionHistoryService $historyService
    ) {
    }

    public function invalidateOldSessions(Account $account, ?string $oldRefreshToken): void
    {
        if ($oldRefreshToken) {
            $hashedRefreshToken = hash('sha256', $oldRefreshToken);

            /** @var \App\Models\RefreshToken|null $refreshTokenRecord */
            $refreshTokenRecord = $account->refreshTokens()
                ->where('token_hash', $hashedRefreshToken)
                ->first();

            if ($refreshTokenRecord) {
                $this->historyService->closeRecord($account, $refreshTokenRecord->session_id, TerminationReason::OVERWRITTEN);
                $refreshTokenRecord->delete();
            }
        }
    }

    public function startNewSession(Account $account): string
    {
        // Admins don't use Redis enforcement
        $sessionId = (string) Str::uuid7();

        $account->update(['active_session_id' => $sessionId]);

        $this->historyService->createRecord($account, $sessionId);

        return $sessionId;
    }
}