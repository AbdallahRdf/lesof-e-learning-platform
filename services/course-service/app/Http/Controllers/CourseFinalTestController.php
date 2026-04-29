<?php

namespace App\Http\Controllers;

use App\Http\Requests\CourseFinalTest\StoreCourseFinalTestRequest;
use App\Http\Requests\CourseFinalTest\UpdateCourseFinalTestRequest;
use App\Http\Resources\CourseFinalTestResource;
use App\Models\Course;
use App\Models\CourseFinalTest;
use App\Services\CourseFinalTestService;
use Illuminate\Support\Facades\Gate;

class CourseFinalTestController extends Controller
{
    public function __construct(
        public CourseFinalTestService $courseFinalTestService
    ) {
    }

    /**
     * Admin: get the full final test state with correct answers.
     */
    public function show(Course $course)
    {
        Gate::authorize('view', CourseFinalTest::class);

        return new CourseFinalTestResource(
            $this->courseFinalTestService->getFinalTest($course)
        );
    }

    public function store(StoreCourseFinalTestRequest $request, Course $course)
    {
        Gate::authorize('create', CourseFinalTest::class);

        // A course can only have one final test
        if ($course->finalTest()->exists()) {
            abort(409, 'This course already has a final test');
        }

        $test = $this->courseFinalTestService->store($course, $request->validated());

        return (new CourseFinalTestResource($test))->response()->setStatusCode(201);
    }

    public function update(UpdateCourseFinalTestRequest $request, Course $course)
    {
        Gate::authorize('update', CourseFinalTest::class);

        $test = $course->finalTest;

        if (!$test) {
            abort(404, 'No final test defined for this course.');
        }

        $this->courseFinalTestService->update($test, $request->validated());

        return new CourseFinalTestResource($test->fresh());
    }

    public function destroy(Course $course)
    {
        Gate::authorize('delete', CourseFinalTest::class);

        $test = $course->finalTest;

        if (!$test) {
            abort(404, 'No final test defined for this course.');
        }

        $this->courseFinalTestService->delete($test);

        return response()->noContent();
    }
}
