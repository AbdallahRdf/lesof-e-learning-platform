<?php

namespace App\Services\Auth;

use App\Enums\Role;
use App\Exceptions\UserProfileSyncException;
use App\Models\Account;
use App\Services\InternalClient;
use App\Services\Session\SessionManagerFactory;
use App\Services\Session\SessionOrchestrator;
use Illuminate\Support\Facades\Hash;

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
        protected SessionOrchestrator $sessionOrchestrator,
        protected InternalClient $internalClient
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
            "role" => Role::USER,
            "email" => $data["email"],
            "password_hash" => Hash::make($data["password"]),
        ]);

        try {
            $response = $this->internalClient->syncWithUserService($account, $data);
        } catch (\Exception $e) {
            $account->forceDelete();
            throw $e;
        }

        $customClaims = [
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name']
        ];
        $sessionManager = $this->sessionManagerFactory->make($account);
        $tokens = $this->sessionOrchestrator->issueSession($account, $customClaims, $sessionManager);

        return [...$tokens, 'user' => $response->json()];
    }
}