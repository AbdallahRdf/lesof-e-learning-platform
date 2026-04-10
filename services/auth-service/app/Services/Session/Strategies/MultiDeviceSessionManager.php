<?php

namespace App\Services\Session\Strategies;

use App\Contracts\SessionManagerInterface;
use App\Enums\TerminationReason;
use App\Models\Account;
use App\Services\Session\SessionHistoryService;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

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
        if (!$oldRefreshToken) {
            return;
        }

        $hashedRefreshToken = hash('sha256', $oldRefreshToken);

        /** @var \App\Models\RefreshToken|null $refreshTokenRecord */
        $refreshTokenRecord = $account->refreshTokens()
            ->where('token_hash', $hashedRefreshToken)
            ->first();

        if ($refreshTokenRecord) {
            $reason = $refreshTokenRecord->expires_at->gt(now())
                ? TerminationReason::OVERWRITTEN
                : TerminationReason::EXPIRED;

            $this->purgeFromRedis($account->id, $refreshTokenRecord->session_id);

            $this->historyService->closeRecord($account, $refreshTokenRecord->session_id, $reason);
            $refreshTokenRecord->delete();
        }
    }

    /**
     * Initializes a new multi-device session in Redis.
     *
     * Uses a Redis pipeline to atomically store the session metadata and map the
     * session ID to the account's active sessions set. This enables immediate
     * revocation and unified Gateway validation via 'session:{sid}'.
     *
     * @param  Account $account   The admin account starting a new session.
     * @param  string  $sessionId The newly generated session ID.
     * @param  string  $metadata  JSON encoded metadata (IP, User Agent, Timestamp).
     * @return void
     */
    public function startNewSession(Account $account, string $sessionId, string $metadata): void
    {
        try {
            $ttlSeconds = config('jwt.refresh_ttl') * 60;

            Redis::pipeline(function ($pipe) use ($account, $sessionId, $metadata, $ttlSeconds) {

                $pipe->setex("session:{$sessionId}", $ttlSeconds, $metadata);

                $pipe->sadd("account:{$account->id}:sessions", $sessionId);

                $pipe->expire("account:{$account->id}:sessions", $ttlSeconds);
            });
        } catch (Exception $e) {
            Log::warning("Redis failed for session: {$account->id}");
        }
    }

    /**
     * Terminates a specific active session.
     *
     * Removes the targeted session from both the global validation keyspace
     * and the account's active sessions set. Clears the database pointer
     * if it matches the terminated session.
     *
     * @param  Account $account   The admin account being logged out.
     * @param  string  $sessionId The specific session ID to terminate.
     * @return void
     */
    public function terminateSession(Account $account, string $sessionId): void
    {
        if ($account->active_session_id === $sessionId) {
            $account->update(['active_session_id' => null]);
        }

        $this->purgeFromRedis($account->id, $sessionId);
    }

    /**
     * Instantly revokes all active sessions for the account.
     *
     * Designed for high-priority security events (e.g., deactivation). It retrieves
     * all mapped SIDs, deletes their corresponding Gateway validation keys, and 
     * purges the account's session set entirely.
     *
     * @param Account $account The account whose sessions are to be terminated.
     * @return void
     */
    public function terminateAllSessions(Account $account): void
    {
        try {
            $setKey = "account:{$account->id}:sessions";
            $sids = Redis::smembers($setKey);

            if (empty($sids)) {
                return;
            }

            $keysToDelete = array_map(fn($sid) => "session:{$sid}", $sids);
            $keysToDelete[] = $setKey; // Delete the Set itself as well

            // DEL takes an array of keys and deletes them all instantly
            Redis::del($keysToDelete);
        } catch (Exception $e) {
            Log::warning("Redis failed for session: {$account->id}");
        }
    }

    /**
     * Internal helper to execute the Redis session purge pipeline.
     *
     * @param string $accountId The ID of the account.
     * @param string $sessionId The ID of the session to remove.
     * @return void
     */
    protected function purgeFromRedis(string $accountId, string $sessionId): void
    {
        try {
            Redis::pipeline(function ($pipe) use ($accountId, $sessionId) {
                $pipe->del("session:{$sessionId}");
                $pipe->srem("account:{$accountId}:sessions", $sessionId);
            });
        } catch (Exception $e) {
            Log::warning("Redis failed for session cleanup: {$accountId}");
        }
    }
}