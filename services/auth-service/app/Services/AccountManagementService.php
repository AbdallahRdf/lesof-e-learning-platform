<?php

namespace App\Services;

use App\Enums\TerminationReason;
use App\Jobs\AccountDeleted;
use App\Models\Account;
use App\Services\Session\SessionOrchestrator;

class AccountManagementService
{
    public function __construct(
        private SessionOrchestrator $sessionOrchestrator,
    ) {
    }

    public function changeStatus(Account $account, array $data): void
    {
        $isActive = (bool) $data['is_active'];
        $newReason = $data['deactivation_reason'] ?? null;

        $statusChanged = ($account->deactivated_at === null) !== $isActive;
        $reasonChanged = ($account->deactivation_reason !== $newReason);

        if (!$statusChanged && !$reasonChanged) {
            return;
        }

        $attributes = [
            'deactivated_at' => $isActive ? null : ($account->deactivated_at ?? now()),
            'deactivation_reason' => $isActive ? null : ($newReason ?? $account->deactivation_reason),
        ];

        $account->update($attributes);

        if (!$isActive && $statusChanged) {
            $this->sessionOrchestrator->terminateAllSessions(
                $account,
                TerminationReason::ACCOUNT_DEACTIVATION
            );
        }
    }

    public function deleteAccount(Account $account): void
    {
        $this->sessionOrchestrator->terminateAllSessions(
            $account,
            TerminationReason::ACCOUNT_DELETION
        );

        $accountId = $account->id;

        $account->delete();

        AccountDeleted::dispatch($accountId)->onQueue('auth.account.deleted');
    }
}