<?php

namespace App\Jobs;

use App\Models\RefreshToken;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;

class UserProfileUpdated implements ShouldQueue
{
    use Queueable, Dispatchable, InteractsWithQueue;

    /**
     * Create a new job instance.
     */
    public function __construct(public string $userId, public string $firstName, public string $lastName)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        RefreshToken::where('account_id', $this->userId)
            ->update([
                'cached_first_name' => $this->firstName,
                'cached_last_name' => $this->lastName
            ]);
    }
}
