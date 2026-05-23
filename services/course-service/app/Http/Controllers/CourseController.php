<?php

namespace App\Http\Controllers;

use App\Http\Requests\Course\StoreCourseRequest;
use App\Http\Requests\Course\UpdateCourseRequest;
use App\Http\Requests\GetCourseUploadUrlRequest;
use App\Http\Resources\AdminCourseResource;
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
    public function getPublishedCourses(Request $request): AnonymousResourceCollection
    {
        $perPage = min($request->query('per_page', 16), 50);
        $filters = $request->only(['search', 'tags']);

        return CourseResource::collection(
            $this->courseService->getPublishedCourses($filters, $perPage)
        );
    }

    /**
     * Display a listing of the admin catalog.
     */
    public function getAdminCatalog(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAdminCatalog', Course::class);

        $perPage = min($request->query('per_page', 16), 50);
        $filters = $request->only(['search', 'tags', 'published', 'trashed', 'with_trashed']);

        return AdminCourseResource::collection(
            $this->courseService->getAdminCatalog($filters, $perPage)
        );
    }

    public function getCourseUploadUrl(GetCourseUploadUrlRequest $request)
    {
        Gate::authorize('getCourseUploadUrl', Course::class);

        $extension = $request->validated('extension') ?? 'jpg';

        return response()->json(
            $this->courseService->getCourseUploadUrl($extension)
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCourseRequest $request)
    {
        Gate::authorize('create', Course::class);

        $course = $this->courseService->store($request->validated());

        return (new AdminCourseResource($course))->response()->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function showPublishedCourse(Course $course)
    {
        return new CourseResource(
            $this->courseService->getCourseDetails($course)
        );
    }

    /**
     * Display the specified resource for admin.
     */
    public function showForAdmin(Course $course)
    {
        Gate::authorize('view', $course);

        return new AdminCourseResource(
            $this->courseService->showForAdmin($course)
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCourseRequest $request, Course $course)
    {
        Gate::authorize('update', $course);

        $course = $this->courseService->update($course, $request->validated());

        return new AdminCourseResource($course);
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
    public function restore(string $courseSlug)
    {
        Gate::authorize('restore', Course::class);

        return new AdminCourseResource(
            $this->courseService->restore($courseSlug)
        );
    }

    /**
     * Permanently delete the specified resource.
     */
    public function forceDelete(string $courseSlug)
    {
        Gate::authorize('forceDelete', Course::class);

        $this->courseService->forceDelete($courseSlug);

        return response()->json(null, 204);
    }
}
