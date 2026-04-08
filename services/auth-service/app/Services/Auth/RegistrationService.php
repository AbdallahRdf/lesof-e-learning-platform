<?php

namespace App\Services\Auth;

use App\Enums\Role;
use App\Exceptions\UserProfileSyncException;
use App\Models\Account;
use App\Services\Session\SessionManagerFactory;
use App\Services\Session\SessionOrchestrator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use \Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Handles the complete lifecycle of a new user registration.
 *
 * Coordinates account creation, User Service profile synchronization,
 * and initial session issuance. On sync failure, rolls back the account
 * creation to maintain data consistency across services.
 */
class RegistrationService
{
    public function __construct(
        protected SessionManagerFactory $sessionManagerFactory,
        protected SessionOrchestrator $sessionOrchestrator
    ) {
    }

    /**
     * Registers a new user account and issues an initial session.
     *
     * Creates the account record, synchronizes profile data with the User Service,
     * then issues a full session (session record, Redis entry, JWT pair).
     * If User Service sync fails, the account is force-deleted to prevent orphaned records.
     *
     * @param  array{
     *     first_name: string,
     *     last_name: string,
     *     phone: string,
     *     email: string,
     *     password: string,
     * } $data Validated registration input.
     *
     * @return array{
     *     access_token: string,
     *     refresh_token: string,
     *     refresh_token_expires_at: \Carbon\CarbonInterface,
     *     user: array<string, mixed>
     * }
     *
     * @throws UserProfileSyncException If the User Service rejects or fails to create the profile.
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
        $tokens = $this->sessionOrchestrator->issueSession($account, $sessionManager);

        return [...$tokens, 'user' => $response->json()];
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
    private function syncWithUserService(Account $account, array $data): Response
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