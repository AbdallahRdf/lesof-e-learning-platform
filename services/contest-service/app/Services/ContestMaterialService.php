<?php

namespace App\Services;

use App\Models\Contest;
use App\Models\ContestMaterial;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ContestMaterialService
{
    public function store(Contest $contest, array $data): ContestMaterial
    {
        $filePath = $data['file']->store('pdfs', 'local');

        return $contest->materials()->create([
            'title' => $data['title'],
            'file_path' => $filePath,
            'original_filename' => $data['file']->getClientOriginalName(),
            'file_size' => $data['file']->getSize(),
        ]);
    }

    public function update(ContestMaterial $material, array $data): ContestMaterial
    {
        if (!$material->contest) {
            throw new NotFoundHttpException('Contest not found');
        }

        if (isset($data['file'])) {
            $this->deleteFile($material);

            $filePath = $data['file']->store('pdfs', 'local');
            $material->update([
                'title' => $data['title'] ?? $material->title,
                'file_path' => $filePath,
                'original_filename' => $data['file']->getClientOriginalName(),
                'file_size' => $data['file']->getSize(),
            ]);
        } else {
            $material->update([
                'title' => $data['title'] ?? $material->title,
            ]);
        }

        return $material->refresh();
    }

    public function delete(ContestMaterial $material): void
    {
        if (!$material->contest) {
            throw new NotFoundHttpException('Contest not found');
        }

        $this->deleteFile($material);
        $material->delete();
    }

    public function getPublicUrl(ContestMaterial $material): string
    {
        if (!$material->contest) {
            throw new NotFoundHttpException('Contest not found');
        }

        $expires_in = 3600;
        $uri = '/contest-materials/' . ltrim($material->file_path, '/');
        $secret = config('services.media-secret');

        $expires = now()->addSeconds($expires_in)->timestamp;
        $rawHash = md5($expires . $uri . " " . $secret, true);

        // base64url without padding
        $signature = rtrim(strtr(base64_encode($rawHash), '+/', '-_'), '=');

        return config('services.media-server.url') . $uri . '?expires=' . $expires . '&sig=' . $signature;
    }

    private function deleteFile(ContestMaterial $material): void
    {
        if ($material->file_path && Storage::disk('local')->exists($material->file_path)) {
            Storage::disk('local')->delete($material->file_path);
        }
    }
}
