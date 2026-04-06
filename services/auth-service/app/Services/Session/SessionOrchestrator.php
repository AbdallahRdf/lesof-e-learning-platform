<?php

namespace App\Services\Session;

use App\Contracts\SessionManagerInterface;
use App\Models\Account;
use App\Services\TokenService;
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
        protected TokenService $tokenService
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

        $account->update(['active_session_id' => $sessionId]);

        $this->historyService->createRecord($account, $sessionId);

        $sessionManager->startNewSession($account, $sessionId);

        return $this->tokenService->generateTokenPair($account);
    }
}