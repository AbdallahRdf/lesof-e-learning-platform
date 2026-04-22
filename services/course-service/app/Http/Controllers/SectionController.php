<?php

namespace App\Http\Controllers;

use App\Http\Requests\Section\ReorderSectionRequest;
use App\Http\Requests\Section\StoreSectionRequest;
use App\Http\Resources\SectionResource;
use App\Models\Course;
use App\Models\Section;
use App\Services\SectionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SectionController extends Controller
{
    public function __construct(
        public SectionService $sectionService
    ) {
    }

    public function store(StoreSectionRequest $request, Course $course)
    {
        Gate::authorize('create', Section::class);

        $section = $this->sectionService->store($course, $request->validated());

        return (new SectionResource($section))->response()->setStatusCode(201);
    }

    public function reorder(ReorderSectionRequest $request, Course $course)
    {
        Gate::authorize('update', Section::class);

        $this->sectionService->reorder($request->validated());

        return SectionResource::collection(
            $course->sections()->ordered()->get()
        );
    }

    public function update(StoreSectionRequest $request, Course $course, Section $section)
    {
        Gate::authorize('update', $section);

        $this->sectionService->update($section, $request->validated());

        return new SectionResource($section->fresh());
    }

    public function destroy(Course $course, Section $section)
    {
        Gate::authorize('delete', $section);

        $this->sectionService->delete($section);

        return response()->noContent();
    }
}
