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
 * Coordinates account creation, User Service profile synchronization.
 * If User Service sync fails, it rollbacks the account creation to prevent orphaned records.
 */
class RegistrationService
{
    public function __construct(
        protected SessionManagerFactory $sessionManagerFactory,
        protected SessionOrchestrator $sessionOrchestrator,
        protected InternalClient $internalClient,
        protected EmailVerificationService $emailVerificationService
    ) {
    }

    /**
     * Registers a new user account and issues an initial session.
     *
     * Creates the account record, synchronizes profile data with the User Service.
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
     * @return void
     *
     * @throws UserProfileSyncException If the User Service rejects or fails to create the profile.
     */
    public function register(array $data): void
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

        $this->emailVerificationService->requestVerification($account);
    }
}