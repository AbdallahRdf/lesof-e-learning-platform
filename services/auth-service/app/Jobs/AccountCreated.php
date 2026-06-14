<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class AccountCreated implements ShouldQueue
{
    use Queueable, Dispatchable, InteractsWithQueue;

    public function __construct(
        public readonly string $accountId,
        public readonly string $email,
        public readonly string $token,
    ) {
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        //
    }
}
