<?php

namespace App\Services\Session\Strategies;

use App\Contracts\SessionManagerInterface;
use App\Enums\TerminationReason;
use App\Models\Account;
use App\Services\Session\SessionHistoryService;

/**
 * Session strategy for admin accounts.
 *
 * Allows multiple concurrent sessions across devices. No Redis session
 * tracking is used — the JWT itself is the sole authentication artifact.
 * Only the specific refresh token provided in the request is invalidated
 * on new login; others remain valid.
 */
class MultiDeviceSessionManager implements SessionManagerInterface
{
    public function __construct(
        protected SessionHistoryService $historyService
    ) {
    }

    /**
     * Invalidates only the session associated with the provided refresh token.
     *
     * Unlike StrictSessionManager, other active sessions for this account
     * are left untouched. If no refresh token is provided, no action is taken.
     *
     * @param  Account     $account         The admin account being logged into.
     * @param  string|null $oldRefreshToken Raw refresh token from the request cookie, if present.
     * @return void
     */
    public function invalidateOldSessions(Account $account, ?string $oldRefreshToken): void
    {
        if ($oldRefreshToken) {
            $hashedRefreshToken = hash('sha256', $oldRefreshToken);

            /** @var \App\Models\RefreshToken|null $refreshTokenRecord */
            $refreshTokenRecord = $account->refreshTokens()
                ->where('token_hash', $hashedRefreshToken)
                ->first();

            if ($refreshTokenRecord) {
                $reason = $refreshTokenRecord->expires_at->gt(now()) ? TerminationReason::OVERWRITTEN : TerminationReason::EXPIRED;

                $this->historyService->closeRecord($account, $refreshTokenRecord->session_id, $reason);
                $refreshTokenRecord->delete();
            }
        }
    }

    /**
     * No-op for admin accounts — session state is not tracked in Redis.
     *
     * Admin sessions are validated solely by JWT signature. Redis is not
     * involved, so no startup action is required.
     *
     * @param  Account $account   Unused.
     * @param  string  $sessionId Unused.
     * @return void
     */
    public function startNewSession(Account $account, string $sessionId): void
    {
        // Admin sessions are not tracked in Redis.
        // JWT signature verification at the Gateway is sufficient.
    }

    /**
     * Clears the active_session_id if it matches the terminated session.
     *
     * Redis cleanup is not needed for admin accounts. The account record
     * is updated to avoid stale session marker data.
     *
     * @param  Account $account   The admin account being logged out.
     * @param  string  $sessionId The session ID being terminated.
     * @return void
     */
    public function terminateSession(Account $account, string $sessionId): void
    {
        if ($account->active_session_id === $sessionId) {
            $account->update(['active_session_id' => null]);
        }
    }

    /**
     * No-op for admin accounts — session state is not tracked in Redis.
     *
     * @param Account $account The account whose sessions are to be terminated.
     * @return void
     */
    public function terminateAllSessions(Account $account): void
    {
        // Admin sessions are not tracked in Redis.
        // JWT signature verification at the Gateway is sufficient.
    }
}