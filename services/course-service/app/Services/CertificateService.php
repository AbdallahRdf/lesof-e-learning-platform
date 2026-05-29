<?php

namespace App\Services;

use App\Models\Certificate;

class CertificateService
{
    public function getCertificates(string $userId, int $perPage)
    {
        return Certificate::query()
            ->where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($perPage);
    }
}