<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class InternalClient
{
    /**
     * Fetch user profile details (Name, etc.)
     */
    public function getUserData(string $userId): array
    {
        return $this->callService(
            config('services.user-service.url') . "/api/users/{$userId}",
            "User Service"
        );
    }

    /**
     * Fetch account identity details (Email, etc.)
     */
    public function getAuthData(string $userId): array
    {
        return $this->callService(
            config('services.auth-service.url') . "/api/accounts/{$userId}",
            "Auth Service"
        );
    }

    private function callService(string $url, string $serviceName): array
    {
        $response = Http::timeout(5)
            ->withHeader('x-internal-service-token', config('services.internal.token'))
            ->acceptJson()
            ->get($url);

        if ($response->failed()) {
            throw new RuntimeException(
                "{$serviceName} returned {$response->status()} for URL: {$url}\n{$response->getBody()}"
            );
        }

        return $response->json('data');
    }
}