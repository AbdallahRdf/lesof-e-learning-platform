<?php

namespace App\Services\Auth;

use App\Exceptions\AccountDeactivatedException;
use App\Models\Account;
use App\Services\Session\SessionManagerFactory;
use App\Services\Session\SessionOrchestrator;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Hash;

/**
 * Coordinates the authentication and session initialization flow.
 *
 * Validates credentials, enforces account status checks, resolves the
 * appropriate session concurrency strategy, and delegates session issuance
 * to the SessionOrchestrator.
 */
class LoginService
{
    public function __construct(
        protected SessionManagerFactory $sessionManagerFactory,
        protected SessionOrchestrator $sessionOrchestrator
    ) {
    }

    /**
     * Authenticates the given credentials and issues a new session.
     *
     * Validates email and password, checks account status, invalidates any
     * existing sessions according to the account's concurrency policy,
     * and returns a fresh JWT pair.
     *
     * @param  array{email: string, password: string} $credentials Validated login input.
     *
     * @return array{
     *     access_token: string,
     *     refresh_token: string,
     *     refresh_token_expires_at: \Carbon\CarbonInterface
     * }
     *
     * @throws AuthenticationException     If email or password is incorrect.
     * @throws AccountDeactivatedException If the account has been deactivated by an admin.
     */
    public function login(array $credentials): array
    {
        $account = $this->resolveAccount($credentials);

        $sessionManager = $this->sessionManagerFactory->make($account);

        $sessionManager->invalidateOldSessions($account, request()->cookie('refresh_token'));

        return $this->sessionOrchestrator->issueSession($account, $sessionManager);
    }

    /**
     * Resolves and validates the account matching the given credentials.
     *
     * @param  array{email: string, password: string} $credentials
     * @return Account The authenticated account.
     *
     * @throws AuthenticationException     If no account matches or password is wrong.
     * @throws AccountDeactivatedException If the account's deactivated_at is set.
     */
    private function resolveAccount(array $credentials): Account
    {
        $account = Account::where('email', $credentials['email'])->first();

        if (!$account || !Hash::check($credentials['password'], $account->password_hash)) {
            throw new AuthenticationException('Invalid credentials.');
        }

        if ($account->deactivated_at !== null) {
            throw new AccountDeactivatedException();
        }

        return $account;
    }
}
