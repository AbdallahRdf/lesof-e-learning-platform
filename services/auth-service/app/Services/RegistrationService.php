<?php

namespace App\Services;

use App\Exceptions\UserProfileSyncException;
use App\Models\Account;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use \Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Throwable;

class RegistrationService
{
    public function register(array $data): array
    {
        $account = Account::create([
            "email" => $data["email"],
            "password_hash" => Hash::make($data["password"]),
        ]);

        try {
            $response = $this->syncWithUserService($account, $data);
        } catch (\Exception $e) {
            $account->forceDelete();
            throw $e;
        }

        $sessionId = (string) Str::uuid7();

        $account->active_session_id = $sessionId;
        $account->save();

        $tokens = app(TokenService::class)->generateTokenPair($account);

        try {
            Redis::setex("session:{$account->id}", now()->diffInSeconds($tokens['refresh_token_expires_at']), $sessionId);
        } catch (\Exception $e) {
            Log::warning('Redis is unavailable, session stored only in PostgreSQL. Error: ' . $e->getMessage());
        }

        $account->loginHistory()->create([
            'session_id' => $sessionId,
            'ip_address' => request()->ip(),
            'device_info' => request()->userAgent(),
        ]);

        return [
            ...$tokens,
            'user' => $response->json()
        ];
    }

    protected function syncWithUserService(Account $account, array $data)
    {
        $response = Http::timeout(5)
            ->retry(2, 100, fn(Throwable $exception, PendingRequest $request) => $exception instanceof ConnectionException, false)
            ->acceptJson()
            ->withHeader('X-Internal-Service-Token', config('services.internal.token'))
            ->post(config('services.user-service.url') . "/api/users", [
                "id" => $account->id,
                "first_name" => $data["first_name"],
                "last_name" => $data["last_name"],
                "phone" => $data["phone"],
            ]);

        if ($response->failed()) {
            Log::critical('User Service rejected profile creation.', [
                'account_id' => $account->id,
                'status' => $response->status(),
                'response_body' => $response->json()
            ]);
            throw new UserProfileSyncException();
        }
        return $response;
    }
}