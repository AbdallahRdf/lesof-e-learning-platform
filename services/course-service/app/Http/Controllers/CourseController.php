<?php

namespace App\Http\Controllers;

use App\Http\Requests\Course\StoreCourseRequest;
use App\Http\Requests\Course\UpdateCourseRequest;
use App\Http\Resources\CourseResource;
use App\Models\Course;
use App\Services\CourseService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function __construct(
        public CourseService $courseService
    ) {
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $per_page = $request->query('per_page', 15);
        $per_page = min($per_page, 50);

        $courses = Course::query()
            ->select(['id', 'title', 'slug', 'summary', 'subject', 'cover_image', 'duration', 'is_premium', 'has_trial', 'price', 'tags', 'created_at'])
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->cursorPaginate($per_page);

        return CourseResource::collection($courses);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCourseRequest $request)
    {
        Gate::authorize('create', Course::class);

        $course = $this->courseService->store($request->validated());

        return (new CourseResource($course))->response()->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Course $course)
    {
        return new CourseResource(
            $this->courseService->getCourseDetails($course)
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCourseRequest $request, Course $course)
    {
        Gate::authorize('update', $course);

        $course = $this->courseService->update($course, $request->validated());

        return new CourseResource($course);
    }

    /**
     * Soft-delete the specified resource.
     */
    public function destroy(Course $course)
    {
        Gate::authorize('delete', $course);

        $this->courseService->delete($course);

        return response()->json(null, 204);
    }

    /**
     * Restore a soft-deleted resource.
     */
    public function restore(string $courseId)
    {
        $course = Course::onlyTrashed()->where('slug', $courseId)->firstOrFail();

        Gate::authorize('restore', $course);

        $course = $this->courseService->restore($course);

        return new CourseResource($course);
    }

    /**
     * Permanently delete the specified resource.
     */
    public function forceDelete(string $courseId)
    {
        $course = Course::onlyTrashed()->where('slug', $courseId)->firstOrFail();

        Gate::authorize('forceDelete', $course);

        $this->courseService->forceDelete($course);

        return response()->json(null, 204);
    }
}
