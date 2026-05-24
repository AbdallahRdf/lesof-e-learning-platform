<?php

namespace App\Jobs;

use App\Traits\ManagesS3Storage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;

class LessonResourceUpdated implements ShouldQueue
{
    use Queueable, Dispatchable, InteractsWithQueue, ManagesS3Storage;

    /**
     * Create a new job instance.
     */
    public function __construct(public string $resourcePath)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $this->purgeOldResource($this->resourcePath, 's3_private');
    }
}
