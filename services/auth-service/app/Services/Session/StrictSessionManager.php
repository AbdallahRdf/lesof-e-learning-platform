<?php

namespace App\Services\Session;

use App\Services\Session\AbstractSessionManager;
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
class StrictSessionManager extends AbstractSessionManager
{
    public function invalidateOldSessions(Account $account, ?string $oldRefreshToken): void
    {
        $account->refreshTokens()->delete();

        if ($account->active_session_id) {
            $terminationReason = $oldRefreshToken ? TerminationReason::OVERWRITTEN : TerminationReason::FORCED_LOGIN;
            $this->closeHistoryRecord($account, $account->active_session_id, $terminationReason);
        }
    }

    public function startNewSession(Account $account): string
    {
        $sessionId = (string) Str::uuid7();

        $account->update(['active_session_id' => $sessionId]);

        $this->createHistoryRecord($account, $sessionId);

        try {
            $ttlSeconds = config('jwt.refresh_ttl') * 60;
            Redis::setex("session:{$account->id}", $ttlSeconds, $sessionId);
        } catch (Exception $e) {
            Log::warning("Redis failed for session: {$account->id}");
        }

        return $sessionId;
    }
}

