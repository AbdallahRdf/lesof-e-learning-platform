<?php

namespace App\Services;

use App\Enums\EnrollmentSource;
use App\Enums\EnrollmentTerminationReason;
use App\Enums\EnrollmentType;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class EnrollmentService
{
    /**
     * User self-enrollment.
     * Free courses → free_tier, premium courses with trial → trial_tier, else 403.
     */
    public function enrollUser(Course $course, string $userId): Enrollment
    {
        if ($course->is_premium && !$course->has_trial) {
            throw new AccessDeniedHttpException('This course requires a payment to enroll.');
        }

        return DB::transaction(function () use ($course, $userId) {

            $hasActiveEnrollment = Enrollment::where('user_id', $userId)
                ->where('course_id', $course->id)
                ->whereNull('termination_reason')
                ->exists();

            if ($hasActiveEnrollment) {
                throw new ConflictHttpException('User already has an active enrollment for this course.');
            }

            $source = $course->is_premium
                ? EnrollmentSource::TRIAL_TIER
                : EnrollmentSource::FREE_TIER;

            $enrollmentType = $course->is_premium
                ? EnrollmentType::TRIAL
                : EnrollmentType::FULL;

            return Enrollment::create([
                'user_id' => $userId,
                'course_id' => $course->id,
                'enrollment_type' => $enrollmentType,
                'source' => $source,
                'enrolled_at' => now(),
            ]);
        });
    }

    /**
     * User self-unenrollment (soft-delete with termination reason).
     */
    public function unenrollUser(Enrollment $enrollment): void
    {
        if (!$enrollment->course) {
            throw new NotFoundHttpException('Course not found.');
        }

        DB::transaction(function () use ($enrollment) {
            $enrollment->update([
                'termination_reason' => EnrollmentTerminationReason::USER_UNENROLLED,
            ]);
            $enrollment->delete();
        });
    }

    /**
     * Admin grants enrollment for a target user.
     */
    public function adminGrant(string $targetUserId, string $courseId, string $adminUserId): Enrollment
    {
        $course = Course::find($courseId);

        if (!$course) {
            throw new NotFoundHttpException('Course not found.');
        }

        return DB::transaction(function () use ($targetUserId, $course, $adminUserId) {
            $enrollment = Enrollment::where('user_id', $targetUserId)
                ->where('course_id', $course->id)
                ->whereNull('termination_reason')
                ->first();

            if (
                $enrollment &&
                $enrollment->source !== EnrollmentSource::FREE_TIER &&
                $enrollment->source !== EnrollmentSource::TRIAL_TIER
            ) {
                throw new ConflictHttpException('User already has an active full enrollment.');
            }

            if ($enrollment) {
                $enrollment->update([
                    'enrollment_type' => EnrollmentType::FULL,
                    'source' => EnrollmentSource::ADMIN_MANUAL,
                    'source_reference_id' => $adminUserId,
                ]);
                return $enrollment->fresh();
            }
            return Enrollment::create([
                'user_id' => $targetUserId,
                'course_id' => $course->id,
                'enrollment_type' => EnrollmentType::FULL,
                'source' => EnrollmentSource::ADMIN_MANUAL,
                'source_reference_id' => $adminUserId,
                'enrolled_at' => now(),
            ]);
        });
    }

    /**
     * Admin revokes enrollment (soft-delete with admin metadata).
     */
    public function adminRevoke(Enrollment $enrollment, string $adminUserId): void
    {
        if (!$enrollment->course) {
            throw new NotFoundHttpException('Course not found.');
        }

        DB::transaction(function () use ($enrollment, $adminUserId) {
            $enrollment->update([
                'termination_reason' => EnrollmentTerminationReason::ADMIN_REVOKED,
                'revoked_by' => $adminUserId,
            ]);
            $enrollment->delete();
        });
    }
}
