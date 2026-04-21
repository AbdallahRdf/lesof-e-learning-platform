<?php

namespace App\Services;

use App\Models\Course;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CourseService
{
    public function store(array $data): Course
    {
        $imagePath = request()->hasFile('cover_image')
            ? request()->file('cover_image')->store('covers', 'public')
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
            'duration' => $data['duration'] ?? null,
            'is_premium' => $data['is_premium'],
            'price' => $data['price'] ?? null,
            'has_trial' => $data['has_trial'] ?? false,
        ]);
    }

    public function update(Course $course, array $data): Course
    {
        if (request()->hasFile('cover_image')) {
            $this->deleteCoverImage($course);
            $data['cover_image'] = request()->file('cover_image')->store('covers', 'public');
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