<?php

namespace App\Services\Session;

use App\Contracts\SessionManagerInterface;
use App\Models\Account;
use App\Enums\TerminationReason;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Exception;
use Str;

/**
 * Enforces a strict single-device session policy. 
 * Logging in will aggressively terminate all prior sessions.
 */
class StrictSessionManager implements SessionManagerInterface
{
    public function __construct(
        protected SessionHistoryService $historyService
    ) {
    }

    public function invalidateOldSessions(Account $account, ?string $oldRefreshToken): void
    {
        // If a refresh token cookie was sent, check if it matches the active session
        $reason = TerminationReason::FORCED_LOGIN;

        if ($oldRefreshToken) {
            $tokenRecord = $account->refreshTokens()
                ->where('token_hash', hash('sha256', $oldRefreshToken))
                ->first();

            if ($tokenRecord && $tokenRecord->session_id === $account->active_session_id) {
                $reason = TerminationReason::OVERWRITTEN;
            }
        }

        $account->refreshTokens()->delete();

        if ($account->active_session_id) {
            $this->historyService->closeRecord($account, $account->active_session_id, $reason);
        }
    }

    public function startNewSession(Account $account): string
    {
        $sessionId = (string) Str::uuid7();

        $account->update(['active_session_id' => $sessionId]);

        $this->historyService->createRecord($account, $sessionId);

        try {
            $ttlSeconds = config('jwt.refresh_ttl') * 60;
            Redis::setex("session:{$account->id}", $ttlSeconds, $sessionId);
        } catch (Exception $e) {
            Log::warning("Redis failed for session: {$account->id}");
        }

        return $sessionId;
    }
}

