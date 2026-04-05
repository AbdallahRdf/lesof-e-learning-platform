<?php

namespace App\Services;

use App\Models\Account;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Handles the generation of JWT access and refresh tokens.
 */
class TokenService
{
    /**
     * Generates a JWT access token and a refresh token for the given account.
     *
     * @param Account $account The account to generate tokens for.
     * @param string|null $sessionId Optional session ID to override the model's current ID.
     * @return array Contains 'access_token', 'refresh_token', and 'refresh_token_expires_at'.
     */
    public function generateTokenPair(Account $account, ?string $sessionId = null): array
    {
        $refreshTokenExpiresAt = now()->addSeconds(config('jwt.refresh_ttl') * 60); // 7 days

        // If a specific session ID is provided (e.g., during refresh),
        // we inject it into the model instance to ensure both the JWT
        // and the Refresh Token record use the original identity.
        if ($sessionId !== null) {
            $account->active_session_id = $sessionId;
        }

        $accessToken = Auth::login($account);

        $refreshToken = $this->createRefreshToken($account, $refreshTokenExpiresAt);

        return [
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'refresh_token_expires_at' => $refreshTokenExpiresAt,
        ];
    }

    /**
     * Creates a new refresh token for the given account.
     *
     * @param Account $account The account to create a refresh token for.
     * @param CarbonInterface $refreshTokenExpiresAt The expiration time for the refresh token.
     * @return string The raw refresh token.
     */
    protected function createRefreshToken(Account $account, CarbonInterface $refreshTokenExpiresAt): string
    {
        $rawToken = Str::random(64);

        $account->refreshTokens()->create([
            'token_hash' => hash('sha256', $rawToken),
            'session_id' => $account->active_session_id,
            'expires_at' => $refreshTokenExpiresAt,
        ]);

        return $rawToken;
    }
}