<?php

namespace App\Services\Auth;

use App\Enums\TerminationReason;
use App\Models\Account;
use App\Services\Session\SessionManagerFactory;
use App\Services\Session\SessionHistoryService;

/**
 * Handles user logout and session termination.
 *
 * Deletes the session's refresh token, closes the session history record,
 * and delegates session cleanup to the appropriate strategy (e.g., Redis
 * deletion for users, no-op for admins).
 */
class LogoutService
{
    public function __construct(
        protected SessionManagerFactory $sessionFactory,
        protected SessionHistoryService $historyService
    ) {
    }

    /**
     * Terminates the session associated with the given user and session ID.
     *
     * Revokes the refresh token for this session, closes the login history
     * record, and delegates platform-specific cleanup to the session manager.
     *
     * @param  string $userId    The UUID of the account to log out.
     * @param  string $sessionId The session ID embedded in the JWT claims.
     * @return void
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the account does not exist.
     */
    public function logout(string $userId, string $sessionId): void
    {
        $account = Account::findOrFail($userId);

        $account->refreshTokens()->where(['session_id' => $sessionId])->delete();
        $this->historyService->closeRecord($account, $sessionId, TerminationReason::LOGOUT);

        $sessionManager = $this->sessionFactory->make($account);
        $sessionManager->terminateSession($account, $sessionId);
    }
}