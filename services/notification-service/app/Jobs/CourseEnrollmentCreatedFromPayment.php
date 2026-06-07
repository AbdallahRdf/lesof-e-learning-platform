<?php

namespace App\Jobs;

use App\Enums\PurchasableType;
use App\Mail\PaymentSuccessMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;

class CourseEnrollmentCreatedFromPayment implements ShouldQueue
{
    use Queueable, Dispatchable, InteractsWithQueue;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(
        public readonly array $metadata,
    ) {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Mail::to($this->metadata['email'])->send(new PaymentSuccessMail(
            firstName: $this->metadata['firstName'],
            lastName: $this->metadata['lastName'],
            purchasableTitle: $this->metadata['purchasableTitle'],
            purchasableSlug: $this->metadata['purchasableSlug'],
            purchasableType: PurchasableType::COURSE->value,
            amount: $this->metadata['amount'],
            currency: $this->metadata['currency'],
        ));
    }
}
