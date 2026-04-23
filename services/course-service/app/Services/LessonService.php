<?php

namespace App\Services;

use App\Enums\ResourceType;
use App\Models\Lesson;
use App\Models\Section;
use Illuminate\Support\Facades\Storage;

class LessonService
{
    public function store(Section $section, array $data): Lesson
    {
        $resourceUrl = $this->handleResource($data);

        return $section->lessons()->create([
            'title' => $data['title'],
            'duration' => $data['duration'],
            'resource_type' => $data['resource_type'],
            'resource_url' => $resourceUrl,
            'is_trial_available' => $data['is_trial_available'] ?? false,
        ]);
    }

    public function update(Lesson $lesson, array $data): Lesson
    {
        $hasNewFile = isset($data['resource_file']);
        $typeChanged = isset($data['resource_type']) && $data['resource_type'] !== $lesson->resource_type->value;

        // If we are uploading a new file, OR changing from a File to a Link, wipe the old file
        if ($hasNewFile || ($typeChanged && $lesson->resource_type !== ResourceType::EXTERNAL_LINK)) {
            $this->deleteResource($lesson);
        }

        // Only process the resource if relevant fields are present
        if ($hasNewFile || isset($data['resource_type']) || isset($data['resource_url'])) {
            $data['resource_url'] = $this->handleResource($data, $lesson);
        }

        $lesson->update($data);

        return $lesson->refresh();
    }

    public function reorder(Section $section, array $data)
    {
        // 1. If a lesson was moved from another section, claim ownership first
        if (isset($data['moved_lesson_id'])) {
            Lesson::where('id', $data['moved_lesson_id'])->update(['section_id' => $section->id]);
        }

        Lesson::setNewOrderByCustomColumn('id', $data['ids']);
    }

    public function delete(Lesson $lesson)
    {
        $this->deleteResource($lesson);
        $lesson->delete();
    }

    private function handleResource(array $data, ?Lesson $lesson = null): ?string
    {
        $type = isset($data['resource_type']) ? ResourceType::from($data['resource_type']) : ($lesson?->resource_type);

        if ($type === ResourceType::EXTERNAL_LINK) {
            return $data['resource_url'] ?? ($lesson?->resource_url);
        }

        if (isset($data['resource_file'])) {
            return $data['resource_file']->store($type->fileStoragePath(), 'local');
        }

        return $lesson?->resource_url;
    }

    private function deleteResource(Lesson $lesson)
    {
        if ($lesson->resource_type !== ResourceType::EXTERNAL_LINK && $lesson->resource_url) {
            if (Storage::disk('local')->exists($lesson->resource_url)) {
                Storage::disk('local')->delete($lesson->resource_url);
            }
        }
    }
}
