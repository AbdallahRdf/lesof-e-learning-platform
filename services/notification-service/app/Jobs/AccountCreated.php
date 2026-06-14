<?php

namespace App\Jobs;

use App\Mail\EmailVerificationRequestedMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;

class AccountCreated implements ShouldQueue
{
    use Queueable, Dispatchable, InteractsWithQueue;

    public function __construct(
        public readonly string $accountId,
        public readonly string $email,
        public readonly string $token
    ) {
    }

    public function handle(): void
    {
        Mail::to($this->email)->send(new EmailVerificationRequestedMail($this->email, $this->token));
    }
}
