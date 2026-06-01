<?php

namespace App\Services\Auth;

use App\Enums\TerminationReason;
use App\Exceptions\AccountDeactivatedException;
use App\Exceptions\InvalidRefreshTokenException;
use App\Models\RefreshToken;
use App\Services\Session\SessionHistoryService;
use App\Services\TokenService;

/**
 * Handles the token refresh flow: validates the refresh token,
 * rotates it for security, and issues a new token pair.
 */
class RefreshService
{
    public function __construct(
        protected SessionHistoryService $historyService,
        protected TokenService $tokenService
    ) {
    }

    /**
     * Validates the refresh token, rotates it, and issues a new token pair
     * preserving the original session identity.
     *
     * @param string|null $rawRefreshToken The raw refresh token from the cookie.
     * @return array Contains 'access_token', 'refresh_token', and 'refresh_token_expires_at'.
     * @throws InvalidRefreshTokenException If the token is missing, not found, or expired.
     * @throws AccountDeactivatedException If the associated account has been deactivated.
     */
    public function refresh(?string $rawRefreshToken): array
    {
        if (!$rawRefreshToken) {
            throw new InvalidRefreshTokenException();
        }

        $tokenRecord = RefreshToken::where('token_hash', hash('sha256', $rawRefreshToken))->first();

        if (!$tokenRecord) {
            throw new InvalidRefreshTokenException();
        }

        if ($tokenRecord->isExpired()) {
            $tokenRecord->delete();

            $this->historyService->closeRecord(
                $tokenRecord->account,
                $tokenRecord->session_id,
                TerminationReason::EXPIRED
            );

            throw new InvalidRefreshTokenException();
        }

        $account = $tokenRecord->account;

        if ($account->deactivated_at !== null) {
            throw new AccountDeactivatedException();
        }

        $sessionId = $tokenRecord->session_id;

        $customClaims = [
            'first_name' => $tokenRecord->cached_first_name,
            'last_name' => $tokenRecord->cached_last_name
        ];

        // Rotate: delete old refresh token before issuing a new one
        $tokenRecord->delete();

        return $this->tokenService->generateTokenPair($account, $customClaims, $sessionId);
    }
}
