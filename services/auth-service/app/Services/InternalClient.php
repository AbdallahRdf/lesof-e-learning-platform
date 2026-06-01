<?php

namespace App\Services;

use App\Models\Account;
use App\Exceptions\UserProfileSyncException;
use RuntimeException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use \Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Throwable;

class InternalClient
{
    /**
     * Fetch user profile details (Name, etc.)
     *
     * Retries up to 2 times on connection failures with a 100ms delay.
     * Uses the shared internal service token for authentication.
     *
     * @param string $userId The ID of the user to fetch profile details for.
     * @return array The user profile details.
     *
     * @throws RuntimeException If the User Service returns a non-2xx response.
     */
    public function getUserData(string $userId): array
    {
        $url = config('services.user-service.url') . "/api/users/{$userId}";

        $response = Http::timeout(5)
            ->retry(2, 100, fn(Throwable $exception, PendingRequest $request) => $exception instanceof ConnectionException, false)
            ->withHeader('x-internal-service-token', config('services.internal.token'))
            ->acceptJson()
            ->get($url);

        if ($response->failed()) {
            throw new RuntimeException(
                "User Service returned {$response->status()} for URL: {$url}\n{$response->getBody()}"
            );
        }

        return $response->json('data');
    }

    /**
     * Synchronizes the new account's profile with the User Service via internal HTTP call.
     *
     * Retries up to 2 times on connection failures with a 100ms delay.
     * Uses the shared internal service token for authentication.
     *
     * @param  Account $account The newly created account whose ID will be used as the profile ID.
     * @param  array   $data    Registration data containing profile fields.
     * @return Response         The successful response from the User Service.
     *
     * @throws UserProfileSyncException If the User Service returns a non-2xx response.
     */
    public function syncWithUserService(Account $account, array $data): Response
    {
        $response = Http::timeout(5)
            ->retry(2, 100, fn(Throwable $exception, PendingRequest $request) => $exception instanceof ConnectionException, false)
            ->acceptJson()
            ->withHeader('x-internal-service-token', config('services.internal.token'))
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