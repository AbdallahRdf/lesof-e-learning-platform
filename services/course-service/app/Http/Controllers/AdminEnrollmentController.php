<?php

namespace App\Http\Controllers;

use App\Http\Requests\Enrollment\AdminGrantEnrollmentRequest;
use App\Http\Resources\EnrollmentResource;
use App\Models\Enrollment;
use App\Services\EnrollmentService;
use Illuminate\Support\Facades\Gate;

class AdminEnrollmentController extends Controller
{
    public function __construct(
        private EnrollmentService $enrollmentService
    ) {
    }

    /**
     * Admin grants enrollment for a target user.
     */
    public function store(AdminGrantEnrollmentRequest $request)
    {
        Gate::authorize('adminCreate', Enrollment::class);

        $enrollment = $this->enrollmentService->adminGrant(
            $request->validated('user_id'),
            $request->validated('course_id'),
            auth()->id()
        );

        return (new EnrollmentResource($enrollment))->response()->setStatusCode(201);
    }

    /**
     * Admin revokes enrollment (soft-delete).
     */
    public function destroy(Enrollment $enrollment)
    {
        Gate::authorize('adminDelete', Enrollment::class);

        $this->enrollmentService->adminRevoke($enrollment, auth()->id());

        return response()->json(null, 204);
    }
}
