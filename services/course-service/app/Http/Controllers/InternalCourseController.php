<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Services\InternalCourseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InternalCourseController extends Controller
{
    public function __construct(
        public InternalCourseService $internalCourseService
    ) {
    }

    public function getCheckoutContext(Request $request, Course $course): JsonResponse
    {
        $validated = $request->validate([
            'user-id' => ['required', 'uuid'],
        ]);

        $context = $this->internalCourseService->getCheckoutContext(
            $course,
            $validated['user-id']
        );

        return response()->json($context);
    }
}