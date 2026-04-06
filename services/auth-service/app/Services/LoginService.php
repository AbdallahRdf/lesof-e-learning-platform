<?php

namespace App\Services;

use App\Exceptions\AccountDeactivatedException;
use App\Models\Account;
use App\Services\Session\SessionManagerFactory;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Hash;

/**
 * Coordinates the authentication and session initialization flow.
 */
class LoginService
{
    public function __construct(
        protected TokenService $tokenService,
        protected SessionManagerFactory $sessionManagerFactory
    ) {
    }

    /**
     * Authenticates credentials, resolves session concurrency, and issues JWTs.
     *
     * @param array $credentials Must contain 'email' and 'password'.
     * @return array Contains 'access_token', 'refresh_token', and 'refresh_token_expires_at'.
     * @throws AuthenticationException If credentials do not match.
     */
    public function login(array $credentials): array
    {
        $account = Account::where('email', $credentials['email'])->first();

        if (!$account || !Hash::check($credentials['password'], $account->password_hash)) {
            throw new AuthenticationException('Invalid credentials.');
        }

        if ($account->deactivated_at !== null) {
            throw new AccountDeactivatedException();
        }

        $sessionManager = $this->sessionManagerFactory->make($account);

        $sessionManager->invalidateOldSessions($account, request()->cookie('refresh_token'));

        $sessionManager->startNewSession($account);

        return $this->tokenService->generateTokenPair($account);
    }
}
