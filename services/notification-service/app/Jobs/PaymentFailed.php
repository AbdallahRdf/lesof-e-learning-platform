<?php

namespace App\Jobs;

use App\Mail\PaymentFailedMail;
use Illuminate\Contracts\Queue\ShouldQueue;

use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;

class PaymentFailed implements ShouldQueue
{
    use Queueable, Dispatchable, InteractsWithQueue;

    public int $tries = 3;
    public int $backoff = 30;

    public function __construct(
        public readonly string $email,
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $rejectionReason,
        public readonly string $purchasableType,
        public readonly string $purchasableTitle,
        public readonly string $purchasableSlug,
        public readonly string $amount,
        public readonly string $currency,
    ) {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Mail::to($this->email)->send(new PaymentFailedMail(
            firstName: $this->firstName,
            lastName: $this->lastName,
            rejectionReason: $this->rejectionReason,
            purchasableType: $this->purchasableType,
            purchasableTitle: $this->purchasableTitle,
            purchasableSlug: $this->purchasableSlug,
            amount: $this->amount,
            currency: $this->currency,
        ));
    }
}
