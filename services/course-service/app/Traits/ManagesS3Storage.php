<?php

namespace App\Traits;

use Illuminate\Support\Facades\Storage;

trait ManagesS3Storage
{
    protected function purgeOldResource(string|array|null $path, string $disk): void
    {
        if (!empty($path)) {
            Storage::disk($disk)->delete($path);
        }
    }
}