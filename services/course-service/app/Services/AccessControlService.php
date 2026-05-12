<?php

namespace App\Services;

use App\Enums\EnrollmentType;
use App\Enums\Role;
use App\Models\Enrollment;
use App\Models\Lesson;

class AccessControlService
{
    /**
     * Check if the user with $user_id has permission to access the lesson, if yes return his enrollment_id
     * if he is an admin return null, if has no permission throw an exception.
     * @param string $user_id
     * @param Lesson $lesson
     * @param mixed $role
     * @return string|null
     */
    public function canAccessLesson(string $user_id, Lesson $lesson, ?Role $role = null): ?string
    {
        if (!$lesson->section->course) {
            abort(404, "Course not found.");
        }

        if ($role === Role::ADMIN) {
            return null;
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