<?php

namespace App\Services;

use App\Enums\EnrollmentType;
use App\Enums\ResourceType;
use App\Models\Course;
use App\Models\CourseAccess;
use App\Models\Enrollment;
use App\Models\Lesson;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CourseService
{
    public function __construct(
        public AccessControlService $accessControlService
    ) {
    }

    public function getCourseDetails(Course $course): Course
    {
        $userId = auth()->hasUser() ? auth()->id() : null;

        if (!$userId) {
            return $course->load('sections.lessons')
                ->setAttribute('user_enrolled', false)
                ->setAttribute('user_access_type', null);
        }

        $enrollment = Enrollment::where('user_id', auth()->id())
            ->where('course_id', $course->id)
            ->first();

        if (!$enrollment) {
            return $course->load('sections.lessons')
                ->setAttribute('user_enrolled', false)
                ->setAttribute('user_access_type', null);
        }

        return $course->load('sections.lessons.lessonProgress')
            ->setAttribute('user_enrolled', true)
            ->setAttribute('user_access_type', $enrollment->enrollment_type->value);
    }

    public function store(array $data): Course
    {
        $imagePath = isset($data['cover_image'])
            ? $data['cover_image']->store('covers', 'public')
            : null;

        $slug = $this->generateUniqueSlug($data['title']);

        return Course::create([
            'title' => $data['title'],
            'slug' => $slug,
            'summary' => $data['summary'],
            'description' => $data['description'],
            'subject' => $data['subject'],
            'requirements' => $data['requirements'] ?? null,
            'skills' => $data['skills'] ?? null,
            'tags' => $data['tags'] ?? null,
            'cover_image' => $imagePath,
            'is_premium' => $data['is_premium'],
            'price' => $data['price'] ?? null,
            'has_trial' => $data['has_trial'] ?? false,
        ]);
    }

    public function update(Course $course, array $data): Course
    {
        if (isset($data['cover_image'])) {
            $this->deleteCoverImage($course);
            $data['cover_image'] = $data['cover_image']->store('covers', 'public');
        }

        // Re-generate slug only when the title changes
        if (isset($data['title']) && $data['title'] !== $course->title) {
            $data['slug'] = $this->generateUniqueSlug($data['title']);
        }

        $course->update($data);

        return $course->refresh();
    }

    public function delete(Course $course): void
    {
        $course->delete();
    }

    public function restore(Course $course): Course
    {
        $course->restore();

        return $course->refresh();
    }

    public function forceDelete(Course $course): void
    {
        $this->deleteCoverImage($course);

        $filePaths = Lesson::withoutGlobalScope('active_parent')
            ->whereIn('section_id', function ($query) use ($course) {
                $query->select('id')
                    ->from('sections')
                    ->where('course_id', $course->id);
            })
            ->where('resource_type', '!=', ResourceType::EXTERNAL_LINK->value)
            ->whereNotNull('resource_url')
            ->pluck('resource_url')
            ->toArray();

        if (!empty($filePaths)) {
            Storage::disk('local')->delete($filePaths);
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

    private function deleteCoverImage(Course $course): void
    {
        if ($course->cover_image && Storage::disk('public')->exists($course->cover_image)) {
            Storage::disk('public')->delete($course->cover_image);
        }
    }
}