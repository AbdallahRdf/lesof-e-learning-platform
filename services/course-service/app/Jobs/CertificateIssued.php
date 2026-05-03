<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;

class CertificateIssued implements ShouldQueue
{
    use Queueable, Dispatchable, InteractsWithQueue;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public readonly string $email,
        public readonly string $fullName,
        public readonly string $courseTitle,
        public readonly string $downloadUrl,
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
