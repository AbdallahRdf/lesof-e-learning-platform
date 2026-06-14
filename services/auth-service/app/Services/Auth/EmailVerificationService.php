<?php

namespace App\Services\Auth;

use App\Jobs\AccountCreated;
use App\Models\Account;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;

class EmailVerificationService
{
    private const TOKEN_EXPIRY = 86400; // 24 hours
    private const COOLDOWN_SECONDS = 60;

    public function requestVerification(Account $account): void
    {
        if ($account->email_verified_at !== null) {
            abort(409, 'Email is already verified.');
        }

        $cooldownKey = "email_verification_cooldown:{$account->id}";

        if (Redis::exists($cooldownKey)) {
            abort(429, 'Please wait before requesting another verification email.');
        }

        $token = Str::random(64);
        $tokenKey = "email_verification_token:{$token}";

        Redis::setex($tokenKey, self::TOKEN_EXPIRY, $account->id);
        Redis::setex($cooldownKey, self::COOLDOWN_SECONDS, 1);

        AccountCreated::dispatch(
            $account->id,
            $account->email,
            $token
        )->onQueue('auth.account.created');
    }

    public function completeVerification(string $token): void
    {
        $tokenKey = "email_verification_token:{$token}";
        $accountId = Redis::get($tokenKey);

        if (!$accountId) {
            abort(404, 'Invalid or expired verification token.');
        }

        $account = Account::find($accountId);

        if (!$account) {
            abort(404, 'Account not found.');
        }

        if ($account->email_verified_at === null) {
            $account->update(['email_verified_at' => now()]);
        }

        Redis::del($tokenKey);
        Redis::del("email_verification_cooldown:{$account->id}");
    }
}
