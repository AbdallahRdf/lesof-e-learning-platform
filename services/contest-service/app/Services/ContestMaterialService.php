<?php

namespace App\Services;

use App\Jobs\ContestMaterialDeleted;
use App\Models\Contest;
use App\Models\ContestMaterial;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ContestMaterialService
{
    public function getMaterialUploadUrl(): array
    {
        $path = 'contest-materials/' . Str::uuid() . '.pdf';

        $uploadUrl = Storage::disk('s3_private')->temporaryUploadUrl(
            $path,
            now()->addMinutes(15)
        );

        return [
            'upload_url' => $uploadUrl,
            'path' => $path
        ];
    }

    public function store(Contest $contest, array $data): ContestMaterial
    {
        return $contest->materials()->create($data);
    }

    public function delete(ContestMaterial $material): void
    {
        if (!$material->contest) {
            throw new NotFoundHttpException('Contest not found');
        }

        $filePath = $material->file_path;

        $material->delete();

        ContestMaterialDeleted::dispatch($filePath)->onQueue('contest.material.deleted');
    }

    public function getPublicUrl(ContestMaterial $material): array
    {
        if (!$material->contest) {
            throw new NotFoundHttpException('Contest not found');
        }

        $expires_in = 60 * 60; // 1 hour in seconds

        $signedUrl = Storage::disk('s3_private')->temporaryUrl(
            $material->file_path,
            now()->addSeconds($expires_in)
        );

        return [
            'url' => $signedUrl,
            'expires_in' => $expires_in,
        ];
    }
}
