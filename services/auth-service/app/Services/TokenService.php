<?php

namespace App\Services;

use App\Models\Account;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Handles JWT access token generation and refresh token issuance.
 *
 * Uses tymon/jwt-auth to generate signed access tokens containing the
 * account ID, role, and session ID as custom claims. Refresh tokens are
 * stored as hashed strings in the database and returned raw to the client.
 */
class TokenService
{
    /**
     * Generates a JWT access token and a hashed refresh token for the given account.
     *
     * If a specific session ID is provided, it is temporarily set on the account
     * model instance to ensure both the JWT claims and the refresh token record
     * reference the correct session (used during token refresh flows).
     *
     * @param  Account     $account   The account to generate tokens for.
     * @param  string|null $sessionId Optional session ID override. Defaults to $account->active_session_id.
     *
     * @return array{
     *     access_token: string,
     *     refresh_token: string,
     *     refresh_token_expires_at: CarbonInterface
     * }
     */
    public function generateTokenPair(Account $account, array $customClaims, ?string $sessionId = null): array
    {
        $refreshTokenExpiresAt = now()->addSeconds(config('jwt.refresh_ttl') * 60); // 7 days

        // If a specific session ID is provided (e.g., during refresh),
        // we inject it into the model instance to ensure both the JWT
        // and the Refresh Token record use the original identity.
        if ($sessionId !== null) {
            $account->active_session_id = $sessionId;
        }

        $accessToken = Auth::claims($customClaims)->login($account);

        $refreshToken = $this->createRefreshToken($account, $refreshTokenExpiresAt, $customClaims['first_name'], $customClaims['last_name']);

        return [
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'refresh_token_expires_at' => $refreshTokenExpiresAt,
        ];
    }

    /**
     * Persists a hashed refresh token record and returns the raw token to the caller.
     *
     * The raw token is only ever returned once and never stored. Only the SHA-256
     * hash is persisted. The session ID links the refresh token to the active session
     * for validation during token refresh and logout flows.
     *
     * @param  Account          $account                 The account owning the token.
     * @param  CarbonInterface  $refreshTokenExpiresAt   The token's expiry timestamp.
     * @return string                                    The raw (unhashed) refresh token.
     */
    protected function createRefreshToken(Account $account, CarbonInterface $refreshTokenExpiresAt, string $firstName, string $lastName): string
    {
        $rawToken = Str::random(64);

        $account->refreshTokens()->create([
            'token_hash' => hash('sha256', $rawToken),
            'session_id' => $account->active_session_id,
            'expires_at' => $refreshTokenExpiresAt,
            'cached_first_name' => $firstName,
            'cached_last_name' => $lastName
        ]);

        return $rawToken;
    }
}