<?php

namespace App\Services;

use App\Enums\EnrollmentType;
use App\Models\Enrollment;
use App\Models\Lesson;

class AccessControlService
{
    public function canAccessLesson(string $user_id, Lesson $lesson): string
    {
        if (!$lesson->section->course) {
            abort(404, "Course not found.");
        }

        $enrollment = Enrollment::where('user_id', $user_id)
            ->where('course_id', $lesson->section->course_id)
            ->first();

        if (!$enrollment) {
            abort(403, "You need to enroll in this course to access the lesson");
        }

        if ($enrollment->enrollment_type !== EnrollmentType::FULL && !$lesson->is_trial_available) {
            abort(403, "You need to purchase the course to access this lesson");
        }

        return $enrollment->id;
    }
}