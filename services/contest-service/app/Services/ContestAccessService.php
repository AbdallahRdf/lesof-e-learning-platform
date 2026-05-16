<?php

namespace App\Services;

use App\Enums\AccessRevocationReason;
use App\Enums\AccessSource;
use App\Models\Contest;
use App\Models\ContestAccess;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ContestAccessService
{
    public function adminGrant(string $targetUserId, string $contestId, string $adminUserId): ContestAccess
    {
        $contest = Contest::find($contestId);

        if (!$contest) {
            throw new NotFoundHttpException('Contest not found.');
        }

        return DB::transaction(function () use ($targetUserId, $contest, $adminUserId) {
            $exists = ContestAccess::where('user_id', $targetUserId)
                ->where('contest_id', $contest->id)
                ->exists();

            if ($exists) {
                throw new ConflictHttpException('User already has active access to this contest.');
            }

            return ContestAccess::create([
                'user_id' => $targetUserId,
                'contest_id' => $contest->id,
                'source' => AccessSource::ADMIN_MANUAL,
                'source_reference_id' => $adminUserId,
                'granted_at' => now(),
            ]);
        });
    }

    public function adminRevoke(ContestAccess $access, string $adminUserId): void
    {
        if (!$access->contest) {
            throw new NotFoundHttpException('Contest not found.');
        }

        DB::transaction(function () use ($access, $adminUserId) {
            $access->update([
                'revoked_at' => now(),
                'revocation_reason' => AccessRevocationReason::ADMIN_REVOKED,
                'revoked_by' => $adminUserId,
            ]);
            $access->delete();
        });
    }
}
