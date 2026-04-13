<?php

namespace App\Services\Auth;

use App\Enums\TerminationReason;
use App\Exceptions\InvalidResetTokenException;
use App\Exceptions\TooManyResetAttemptsException;
use App\Jobs\PasswordResetRequested;
use App\Models\Account;
use App\Models\PasswordResetToken;
use App\Services\Session\SessionOrchestrator;
use Hash;
use Str;

/**
 * Handles the password reset lifecycle for user accounts.
 *
 * Manages token generation, rate limiting, email dispatch, and
 * password update. Invalidates the active session after a successful
 * reset to force re-authentication with the new credentials.
 */
class PasswordResetService
{
    public function __construct(
        protected SessionOrchestrator $sessionOrchestrator
    ) {
    }

    /**
     * Initiates a password reset request for the given email address.
     *
     * Silently returns if the email does not match any account —
     * this prevents email enumeration by giving the same response
     * regardless of whether the account exists.
     *
     * Enforces a one-request-per-minute rate limit per email address.
     * Replaces any existing token before creating a new one.
     *
     * @param  array{email: string} $data Validated request data.
     * @return void
     *
     * @throws TooManyResetAttemptsException If a reset was already requested within the last minute.
     */
    public function requestReset(array $data): void
    {
        $email = $data['email'];
        $account = Account::where('email', $email)->first();

        if (!$account) {
            return;
        }

        $existing = PasswordResetToken::where('email', $email)->first();

        if ($existing && $existing->created_at->gt(now()->subMinutes(1))) {
            throw new TooManyResetAttemptsException();
        }

        PasswordResetToken::where('email', $email)->delete();

        $token = Str::random(60);

        PasswordResetToken::create([
            'email' => $email,
            'token_hash' => hash('sha256', $token),
            'created_at' => now(),
        ]);

        PasswordResetRequested::dispatch($email, $token)->onQueue('auth.account.password_reset_requested');
    }

    /**
     * Resets the account password using a valid reset token.
     *
     * Verifies the token exists and has not expired (1 hour TTL).
     * Updates the password hash, deletes all reset tokens for the email,
     * and invalidates the account's active Redis session to force re-login.
     *
     * @param  array{
     *     email: string,
     *     token: string,
     *     password: string,
     *     password_confirmation: string
     * } $data Validated reset input.
     *
     * @return void
     *
     * @throws InvalidResetTokenException If the token is missing, invalid, or expired.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If no account matches the email (data integrity failure).
     */
    public function resetPassword(array $data): void
    {
        $tokenRecord = PasswordResetToken::where('email', $data['email'])
            ->where('token_hash', hash('sha256', $data['token']))
            ->first();

        if (!$tokenRecord || $tokenRecord->isExpired()) {
            throw new InvalidResetTokenException();
        }

        $account = Account::where('email', $data['email'])->firstOrFail();

        $this->sessionOrchestrator->terminateAllSessions($account, TerminationReason::PASSWORD_RESET);

        $account->update(["password_hash" => Hash::make($data["password"])]);

        PasswordResetToken::where('email', $data['email'])->delete();
    }
}