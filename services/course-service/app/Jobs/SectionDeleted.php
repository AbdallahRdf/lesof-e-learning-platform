<?php

namespace App\Jobs;

use App\Traits\ManagesS3Storage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;

class SectionDeleted implements ShouldQueue
{
    use Queueable, Dispatchable, InteractsWithQueue, ManagesS3Storage;

    /**
     * Create a new job instance.
     */
    public function __construct(public array $filePaths)
    {
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $this->purgeOldResource($this->filePaths, 's3_private');
    }
}
