<?php

namespace App\Services;

use App\Enums\Role;
use App\Exceptions\UserProfileSyncException;
use App\Models\Account;
use App\Services\Session\SessionManagerFactory;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use \Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Handles the complete lifecycle of a new user registration.
 */
class RegistrationService
{
    public function __construct(
        protected TokenService $tokenService,
        protected SessionManagerFactory $sessionManagerFactory
    ) {
    }

    /**
     * Registers a new account, synchronizes profile data with the User Service, 
     * and initializes session state.
     *
     * @param array $data User registration details (first_name, last_name, phone, email, password, password_confirmation).
     * @return array Contains access token, refresh token, expiration data, and user profile data.
     * @throws \Exception If profile synchronization fails.
     */
    public function register(array $data): array
    {
        $account = Account::create([
            "role" => Role::USER->value,
            "email" => $data["email"],
            "password_hash" => Hash::make($data["password"]),
        ]);

        try {
            $response = $this->syncWithUserService($account, $data);
        } catch (\Exception $e) {
            $account->forceDelete();
            throw $e;
        }

        $sessionManager = $this->sessionManagerFactory->make($account);

        $sessionManager->startNewSession($account);

        $tokens = $this->tokenService->generateTokenPair($account);

        return [
            ...$tokens,
            'user' => $response->json()
        ];
    }

    /**
     * Synchronizes the new account's profile data with the User Service.
     *
     * @param Account $account The newly created account.
     * @param array $data The registration data containing profile information.
     * @return \Illuminate\Http\Client\Response The response from the User Service.
     * @throws UserProfileSyncException If the User Service rejects the profile creation.
     */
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