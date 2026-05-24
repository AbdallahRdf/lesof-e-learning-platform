<?php

namespace App\Services;

use App\Enums\ResourceType;
use App\Jobs\CourseDeleted;
use App\Jobs\CourseImageUpdated;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CourseService
{
    public function getPublishedCourses(array $filters, int $perPage): CursorPaginator
    {
        return Course::query()
            ->select(['id', 'title', 'slug', 'summary', 'image_path', 'duration', 'is_premium', 'has_trial', 'price', 'tags', 'created_at'])
            ->where('is_published', true)
            ->filter($filters)
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->cursorPaginate($perPage);
    }

    public function getAdminCatalog(array $filters, int $perPage)
    {
        $query = Course::query();

        if (($filters['trashed'] ?? null) === 'true') {
            $query->onlyTrashed();
        } elseif (($filters['with_trashed'] ?? null) === 'true') {
            $query->withTrashed();
        }

        // Evaluate publication status matrix filters
        if (isset($filters['published'])) {
            $query->where('is_published', filter_var($filters['published'], FILTER_VALIDATE_BOOLEAN));
        }

        return $query
            ->select(['id', 'title', 'slug', 'summary', 'image_path', 'duration', 'is_premium', 'has_trial', 'price', 'tags', 'is_published', 'created_at', 'deleted_at'])
            ->filter($filters)
            ->orderBy('id', 'desc')
            ->paginate($perPage);
    }

    public function getCourseDetails(Course $course): Course
    {
        if (!$course->is_published) {
            throw new NotFoundHttpException('Course not found.');
        }

        $userId = auth()->hasUser() ? auth()->id() : null;

        if (!$userId) {
            return $course->load(['sections.lessons', 'finalTest' => fn($query) => $query->withCount('questions')])
                ->setAttribute('user_enrolled', false)
                ->setAttribute('user_access_type', null);
        }

        $enrollment = Enrollment::where('user_id', auth()->id())
            ->where('course_id', $course->id)
            ->first();

        if (!$enrollment) {
            return $course->load(['sections.lessons', 'finalTest' => fn($query) => $query->withCount('questions')])
                ->setAttribute('user_enrolled', false)
                ->setAttribute('user_access_type', null);
        }

        return $course->load(['sections.lessons.lessonProgress', 'finalTest' => fn($query) => $query->withCount('questions')])
            ->setAttribute('user_enrolled', true)
            ->setAttribute('user_access_type', $enrollment->enrollment_type->value);
    }

    public function showForAdmin(Course $course)
    {
        return $course->load(['sections.lessons', 'finalTest' => fn($query) => $query->withCount('questions')]);
    }

    public function getCourseUploadUrl(string $extension): array
    {
        $path = 'course-covers/' . Str::uuid() . '.' . $extension;

        $uploadUrl = Storage::disk('s3_public')->temporaryUploadUrl(
            $path,
            now()->addMinutes(15)
        );

        return [
            'upload_url' => $uploadUrl,
            'path' => $path
        ];
    }

    public function store(array $data): Course
    {
        $slug = $this->generateUniqueSlug($data['title']);

        return Course::create([
            'title' => $data['title'],
            'slug' => $slug,
            'summary' => $data['summary'],
            'description' => $data['description'],
            'requirements' => $data['requirements'] ?? null,
            'skills' => $data['skills'] ?? null,
            'tags' => $data['tags'] ?? null,
            'image_path' => $data['image_path'] ?? null,
            'is_premium' => $data['is_premium'],
            'price' => $data['price'] ?? null,
            'has_trial' => $data['has_trial'] ?? false,
        ]);
    }

    public function update(Course $course, array $data): Course
    {
        // Re-generate slug only when the title changes
        if (isset($data['title']) && $data['title'] !== $course->title) {
            $data['slug'] = $this->generateUniqueSlug($data['title']);
        }

        $oldImagePath = $course->image_path;

        $course->update($data);

        if ($oldImagePath && isset($data['image_path'])) {
            CourseImageUpdated::dispatch($oldImagePath)->onQueue('course.course.image_updated');
        }

        return $course->refresh();
    }

    public function delete(Course $course): void
    {
        $course->delete();
    }

    public function restore(string $courseSlug): Course
    {
        $course = Course::onlyTrashed()->where('slug', $courseSlug)->firstOrFail();

        $course->restore();

        return $course->refresh();
    }

    public function forceDelete(string $courseSlug): void
    {
        $course = Course::onlyTrashed()->where('slug', $courseSlug)->firstOrFail();

        $filePaths = Lesson::whereIn('section_id', function ($query) use ($course) {
            $query->select('id')
                ->from('sections')
                ->where('course_id', $course->id);
        })
            ->where('resource_type', '!=', ResourceType::EXTERNAL_LINK->value)
            ->whereNotNull('resource_path')
            ->pluck('resource_path')
            ->toArray();

        if ($course->image_path || !empty($filePaths)) {
            CourseDeleted::dispatch($course->image_path, $filePaths)->onQueue('course.course.deleted');
        }
        $course->forceDelete();
    }

    public function generateUniqueSlug(string $title): string
    {
        $slug = Str::slug($title);

        if (Course::where('slug', $slug)->exists()) {
            $slug = $slug . '-' . Str::lower(Str::random(5));
        }

        return $slug;
    }
}