<?php

namespace App\Services;

use App\Enums\PurchasableType;
use RuntimeException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Throwable;

class InternalClientService
{
    /**
     * Fetch purchasable data (price, etc.)
     *
     * Retries up to 2 times on connection failures with a 100ms delay.
     * Uses the shared internal service token for authentication.
     *
     * @return array The purchasable data.
     *
     * @throws RuntimeException If the {$purchasableType} Service returns a non-2xx response.
     */
    public function getPurchasableData(string $purchasableId, string $purchasableType, string $userId): array
    {
        if ($purchasableType === PurchasableType::COURSE->value) {
            $url = config('services.course-service.url') . "/api/internal/courses/{$purchasableId}?user-id={$userId}";
        } else if ($purchasableType === PurchasableType::CONTEST->value) {
            $url = config('services.contest-service.url') . "/api/internal/contests/{$purchasableId}?user-id={$userId}";
        }

        $response = Http::timeout(5)
            ->retry(2, 100, fn(Throwable $exception, PendingRequest $request) => $exception instanceof ConnectionException, false)
            ->withHeader('x-internal-service-token', config('services.internal.token'))
            ->acceptJson()
            ->get($url);

        if ($response->failed()) {
            throw new RuntimeException(
                "{$purchasableType} Service returned {$response->status()} for URL: {$url}\n{$response->getBody()}"
            );
        }

        return $response->json();
    }
}