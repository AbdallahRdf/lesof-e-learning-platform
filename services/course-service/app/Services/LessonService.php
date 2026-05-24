<?php

namespace App\Services;

use App\Enums\ResourceType;
use App\Jobs\LessonCompleted;
use App\Jobs\LessonDeleted;
use App\Jobs\LessonResourceUpdated;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Section;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LessonService
{
    public function __construct(
        public AccessControlService $accessControlService
    ) {
    }

    public function show(Lesson $lesson)
    {
        $enrollmentId = $this->accessControlService->canAccessLesson(Auth::user()->id, $lesson, Auth::user()->role);

        if ($lesson->resource_type !== ResourceType::VIDEO && $enrollmentId !== null) {
            LessonCompleted::dispatch($enrollmentId, $lesson->id)->onQueue("course.lesson.completed");
        }

        if ($lesson->resource_type === ResourceType::EXTERNAL_LINK) {
            return $lesson;
        }

        return $this->handleTemporaryUrl($lesson);
    }

    public function getLessonUploadUrl(string $extension): array
    {
        $path = 'lesson-resources/' . Str::uuid() . '.' . $extension;

        $uploadUrl = Storage::disk('s3_private')->temporaryUploadUrl(
            $path,
            now()->addMinutes(15)
        );

        return [
            'upload_url' => $uploadUrl,
            'path' => $path
        ];
    }

    public function store(Section $section, array $data): Lesson
    {
        if (!$section->course) {
            abort(404);
        }

        $lesson = $section->lessons()->create([
            'title' => $data['title'],
            'duration' => $data['duration'],
            'resource_type' => $data['resource_type'],
            'resource_path' => $data['resource_path'],
            'is_trial_available' => $data['is_trial_available'] ?? false,
        ]);

        $this->syncCourseDuration($section->course);

        if ($lesson->resource_type === ResourceType::EXTERNAL_LINK) {
            return $lesson;
        }

        return $this->handleTemporaryUrl($lesson);
    }

    public function update(Lesson $lesson, array $data): Lesson
    {
        if (!$lesson->section->course) {
            abort(404);
        }

        $hasNewFile = isset($data['resource_path']) && $data['resource_path'] !== $lesson->resource_path;
        $hasOldFile = $lesson->resource_type !== ResourceType::EXTERNAL_LINK;

        $oldPath = $lesson->resource_path;
        $oldDuration = $lesson->duration;

        $lesson->update($data);

        if ($hasNewFile && $hasOldFile) {
            LessonResourceUpdated::dispatch($oldPath)->onQueue('course.lesson.resource_updated');
        }

        if (isset($data['duration']) && $oldDuration !== $data['duration']) {
            $this->syncCourseDuration($lesson->section->course);
        }

        return $this->handleTemporaryUrl($lesson);
    }

    public function reorder(Section $section, array $data)
    {
        if (!$section->course) {
            abort(404);
        }
        // 1. If a lesson was moved from another section, claim ownership first
        if (isset($data['moved_lesson_id'])) {
            Lesson::where('id', $data['moved_lesson_id'])->update(['section_id' => $section->id]);
        }

        Lesson::setNewOrderByCustomColumn('id', $data['ids']);
    }

    public function delete(Lesson $lesson)
    {
        if (!$lesson->section->course) {
            abort(404);
        }

        $course = $lesson->section->course;

        $resourcePath = $lesson->resource_path;
        $resourceType = $lesson->resource_type;

        $lesson->delete();

        if ($resourceType !== ResourceType::EXTERNAL_LINK) {
            LessonDeleted::dispatch($resourcePath)->onQueue('course.lesson.deleted');
        }

        $this->syncCourseDuration($course);
    }

    private function syncCourseDuration(Course $course): void
    {
        // Sum all lessons across all sections of the course
        $totalSeconds = Lesson::whereIn('section_id', function ($query) use ($course) {
            $query->select('id')->from('sections')->where('course_id', $course->id);
        })->sum('duration');

        $course->update(['duration' => $totalSeconds]);
    }

    private function handleTemporaryUrl(Lesson $lesson): Lesson
    {
        $expires_in = 2 * 60 * 60; // 2 hours in seconds

        $signedUrl = Storage::disk('s3_private')->temporaryUrl(
            $lesson->resource_path,
            now()->addSeconds($expires_in)
        );

        return $lesson->setAttribute('signedUrl', $signedUrl)
            ->setAttribute('expires_in', $expires_in);
    }
}
