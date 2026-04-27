<?php

namespace App\Http\Controllers;

use App\Http\Resources\EnrollmentResource;
use App\Models\Course;
use App\Models\Enrollment;
use App\Services\EnrollmentService;
use Illuminate\Support\Facades\Gate;

class EnrollmentController extends Controller
{
    public function __construct(
        private EnrollmentService $enrollmentService
    ) {
    }

    /**
     * User self-enrollment.
     */
    public function store(Course $course)
    {
        return (new EnrollmentResource(
            $this->enrollmentService->enrollUser($course, auth()->id())
        ))->response()->setStatusCode(201);
    }

    /**
     * User self-unenrollment (soft-delete).
     */
    public function destroy(Enrollment $enrollment)
    {
        Gate::authorize('delete', $enrollment);

        $this->enrollmentService->unenrollUser($enrollment);

        return response()->noContent();
    }
}
