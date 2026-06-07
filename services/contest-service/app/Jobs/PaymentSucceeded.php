<?php

namespace App\Jobs;

use App\Enums\AccessSource;
use App\Enums\PurchasableType;
use App\Models\ContestAccess;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;

class PaymentSucceeded implements ShouldQueue
{
    use Queueable, Dispatchable, InteractsWithQueue;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(
        public readonly string $paymentId,
        public readonly string $userId,
        public readonly string $purchasableType,
        public readonly string $purchasableId,
        public readonly array $metadata,
    ) {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if ($this->purchasableType !== PurchasableType::CONTEST->value) {
            return;
        }

        DB::transaction(function () {
            $exists = ContestAccess::where('user_id', $this->userId)
                ->where('contest_id', $this->purchasableId)
                ->whereNull('revoked_by')
                ->exists();

            if ($exists) {
                return;
            }

            ContestAccess::create([
                'user_id' => $this->userId,
                'contest_id' => $this->purchasableId,
                'source' => AccessSource::PAYMENT,
                'source_reference_id' => $this->paymentId,
                'granted_at' => now(),
            ]);

            ContestAccessGrantedFromPayment::dispatch($this->metadata)->onQueue('contest.access.granted.payment');
        });
    }
}
