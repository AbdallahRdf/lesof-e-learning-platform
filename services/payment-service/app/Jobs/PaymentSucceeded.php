<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;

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
    }

    public function handle(): void
    {
    }
}
