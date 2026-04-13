<?php

namespace App\Services\Session;

use App\Contracts\SessionManagerInterface;
use App\Enums\Role;
use App\Enums\TerminationReason;
use App\Models\Account;
use App\Services\TokenService;
use Exception;
use Illuminate\Support\Facades\Redis;
use Log;
use Str;

/**
 * Orchestrates the common steps required to issue a new session.
 *
 * Encapsulates the shared sequence of generating a session ID, persisting it
 * on the account, recording login history, delegating platform-specific session
 * startup to the strategy, and generating the JWT pair. Both LoginService and
 * RegistrationService delegate to this class to avoid duplication.
 */
class SessionOrchestrator
{
    public function __construct(
        protected SessionHistoryService $historyService,
        protected TokenService $tokenService,
        protected SessionManagerFactory $sessionManagerFactory
    ) {
    }

    /**
     * Issues a new session for the given account using the provided strategy.
     *
     * Generates a UUID v7 session ID, updates the account record, creates a
     * login history entry, triggers strategy-specific session startup (e.g.,
     * Redis write for users), and returns a JWT access/refresh token pair.
     *
     * @param  Account                  $account        The account receiving the session.
     * @param  SessionManagerInterface  $sessionManager The concurrency strategy to apply.
     *
     * @return array{
     *     access_token: string,
     *     refresh_token: string,
     *     refresh_token_expires_at: \Carbon\CarbonInterface
     * }
     */
    public function issueSession(Account $account, SessionManagerInterface $sessionManager): array
    {
        $sessionId = (string) Str::uuid7();

        $metadata = json_encode([
            "account_id" => $account->id,
            "user_agent" => request()->userAgent(),
            "ip" => request()->ip(),
            "created_at" => now()->toDateTimeString(),
        ]);

        $account->update(['active_session_id' => $sessionId]);

        $this->historyService->createRecord($account, $sessionId);

        $sessionManager->startNewSession($account, $sessionId, $metadata);

        return $this->tokenService->generateTokenPair($account);
    }

    /**
     * Forcibly terminates all active sessions for an account.
     * Used by password reset, account deactivation and account deletion flows.
     *
     * @param  Account  $account The account whose sessions are to be terminated.
     * @param  TerminationReason $reason The reason for terminating the sessions.
     *
     * @return void
     */
    public function terminateAllSessions(Account $account, TerminationReason $reason): void
    {
        $account->refreshTokens()->delete();
        $this->historyService->closeAllOpenRecords($account, $reason);

        $sessionManager = $this->sessionManagerFactory->make($account);
        $sessionManager->terminateAllSessions($account);

        $account->update(['active_session_id' => null]);
    }
}