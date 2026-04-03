<?php

namespace App\Services;

use App\Models\Account;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class TokenService
{
    public function generateTokenPair(Account $account): array
    {
        $refreshTokenExpiresAt = now()->addSeconds(config('jwt.refresh_ttl') * 60); // 7 days

        $accessToken = Auth::login($account);

        $refreshToken = $this->createRefreshToken($account, $refreshTokenExpiresAt);

        return [
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'refresh_token_expires_at' => $refreshTokenExpiresAt,
        ];
    }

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