<?php

namespace App\Services\Session\Strategies;

use App\Contracts\SessionManagerInterface;
use App\Models\Account;
use App\Enums\TerminationReason;
use App\Services\Session\SessionHistoryService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Exception;

/**
 * Session strategy for standard user accounts.
 *
 * Enforces a strict single-device policy: any new login immediately invalidates
 * all prior sessions for the account. Session state is persisted in Redis with
 * a TTL matching the refresh token expiry.
 */
class StrictSessionManager implements SessionManagerInterface
{
    public function __construct(
        protected SessionHistoryService $historyService
    ) {
    }

    /**
     * Invalidates all existing sessions for the account before a new login.
     *
     * Deletes all refresh tokens for the account. If the incoming request
     * carries a refresh token cookie matching the current session, the
     * termination reason is recorded as OVERWRITTEN; otherwise FORCED_LOGIN.
     *
     * @param  Account     $account          The account being logged into.
     * @param  string|null $oldRefreshToken  Raw refresh token from the request cookie, if present.
     * @return void
     */
    public function invalidateOldSessions(Account $account, ?string $oldRefreshToken): void
    {
        // If a refresh token cookie was sent, check if it matches the active session
        $reason = TerminationReason::FORCED_LOGIN;

        if ($oldRefreshToken) {
            $tokenRecord = $account->refreshTokens()
                ->where('token_hash', hash('sha256', $oldRefreshToken))
                ->first();

            if ($tokenRecord && $tokenRecord->session_id === $account->active_session_id) {
                $reason = $tokenRecord->expires_at->gt(now()) ? TerminationReason::OVERWRITTEN : TerminationReason::EXPIRED;
            }
        }

        $account->refreshTokens()->delete();

        if ($account->active_session_id) {
            $this->historyService->closeRecord($account, $account->active_session_id, $reason);
        }
    }

    /**
     * Writes the session ID to Redis with a TTL matching the refresh token expiry.
     *
     * The API Gateway reads this key on every request to validate that the
     * session is still active. If Redis is unavailable, a warning is logged
     * but the login proceeds.
     *
     * @param  Account $account   The account starting a new session.
     * @param  string  $sessionId The newly generated session ID to store.
     * @return void
     */
    public function startNewSession(Account $account, string $sessionId): void
    {
        try {
            $metadata = json_encode([
                "account_id" => $account->id,
                "user_agent" => request()->userAgent(),
                "ip" => request()->ip(),
                "created_at" => now()->toDateTimeString(),
            ]);
            $ttlSeconds = config('jwt.refresh_ttl') * 60;

            Redis::setex("session:{$sessionId}", $ttlSeconds, $metadata);
        } catch (Exception $e) {
            Log::warning("Redis failed for session: {$account->id}");
        }
    }

    /**
     * Clears the account's active session from both the database and Redis.
     *
     * @param  Account $account   The account being logged out.
     * @param  string  $sessionId The session ID being terminated (unused here, kept for interface consistency).
     * @return void
     */
    public function terminateSession(Account $account, string $sessionId): void
    {
        $account->update(['active_session_id' => null]);

        try {
            Redis::del("session:{$sessionId}");
        } catch (Exception $e) {
            Log::warning("Redis failed for session: {$account->id}");
        }
    }

    /**
     * Clears the account's active session from Redis.
     *
     * @param Account $account The account whose sessions are to be terminated.
     * @return void
     */
    public function terminateAllSessions(Account $account): void
    {
        try {
            Redis::del("session:{$account->active_session_id}");
        } catch (Exception $e) {
            Log::warning("Redis failed for session: {$account->id}");
        }
    }
}

