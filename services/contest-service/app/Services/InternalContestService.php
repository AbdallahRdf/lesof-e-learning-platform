<?php

namespace App\Services;

use App\Models\Contest;
use App\Models\ContestAccess;

class InternalContestService
{
    /**
     * Compile eligibility and financial metadata for internal service checkout processing.
     *
     * @return array{can_purchase: bool, reason: ?string, price: string, currency: string, title: string, slug: string}
     */
    public function getCheckoutContext(Contest $contest, string $userId): array
    {
        $currencyCode = $contest->price ? $contest->price->getCurrency()->getCurrencyCode() : 'MAD';

        if (!$contest->is_premium) {
            return [
                'can_purchase' => false,
                'reason' => 'The contest is free; no payment transaction is required.',
                'price' => '0.00',
                'currency' => $currencyCode,
                'title' => $contest->title,
                'slug' => $contest->slug,
            ];
        }

        $hasActiveAccess = ContestAccess::where('user_id', $userId)
            ->where('contest_id', $contest->id)
            ->whereNull('revoked_by')
            ->exists();

        $priceAmount = $contest->price ? (string) $contest->price->getAmount() : '0.00';

        return [
            'can_purchase' => !$hasActiveAccess,
            'reason' => $hasActiveAccess ? 'You already possess an active access pass for this contest.' : null,
            'price' => $priceAmount,
            'currency' => $currencyCode,
            'title' => $contest->title,
            'slug' => $contest->slug,
        ];
    }
}