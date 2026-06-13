<?php

namespace App\Services;

use App\Enums\ResourceType;
use App\Jobs\SectionDeleted;
use App\Models\Course;
use App\Models\Section;
use Illuminate\Support\Facades\Storage;

class SectionService
{
    public function store(Course $course, array $data): Section
    {
        return $course->sections()->create($data);
    }

    public function reorder(array $data)
    {
        Section::setNewOrderByCustomColumn('id', $data['ids']);
    }

    public function update(Section $section, array $data)
    {
        if (!$section->course) {
            abort(404);
        }
        $section->update($data);
    }

    public function delete(Section $section)
    {
        if (!$section->course) {
            abort(404);
        }
        $filePaths = $section->lessons()
            ->where('resource_type', '!=', ResourceType::EXTERNAL_LINK->value)
            ->whereNotNull('resource_path')
            ->pluck('resource_path')
            ->toArray();

        $section->delete();

        if (!empty($filePaths)) {
            SectionDeleted::dispatch($filePaths)->onQueue('course.section.deleted');
        }
    }
}