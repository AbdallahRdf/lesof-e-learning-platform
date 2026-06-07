<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Enums\EnrollmentSource;

class InternalCourseService
{
    /**
     * Compile eligibility and financial metadata for internal service checkout processing.
     *
     * @return array{can_purchase: bool, reason: ?string, price: string, currency: string, title: string, slug: string}
     */
    public function getCheckoutContext(Course $course, string $userId): array
    {
        $hasEnrollment = Enrollment::where('user_id', $userId)
            ->where('course_id', $course->id)
            ->whereIn('source', [
                EnrollmentSource::PAYMENT,
                EnrollmentSource::ADMIN_MANUAL
            ])
            ->whereNull('revoked_by')
            ->exists();

        $priceAmount = $course->price ? (string) $course->price->getAmount() : '0.00';
        $currencyCode = $course->price ? $course->price->getCurrency()->getCurrencyCode() : 'MAD';

        return [
            'can_purchase' => !$hasEnrollment,
            'reason' => $hasEnrollment ? 'You already have full access to this course.' : null,
            'price' => $priceAmount,
            'currency' => $currencyCode,
            'title' => $course->title,
            'slug' => $course->slug,
        ];
    }
}