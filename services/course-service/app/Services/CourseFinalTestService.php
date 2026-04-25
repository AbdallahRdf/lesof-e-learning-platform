<?php

namespace App\Services;

use App\Models\Course;
use App\Models\CourseFinalTest;

class CourseFinalTestService
{
    public function store(Course $course, array $data): CourseFinalTest
    {
        if (!isset($data['passing_score'])) {
            $data['passing_score'] = 80;
        }

        return $course->finalTest()->create($data);
    }

    public function update(CourseFinalTest $courseFinalTest, array $data): void
    {
        $courseFinalTest->update($data);
    }

    public function delete(CourseFinalTest $courseFinalTest): void
    {
        $courseFinalTest->delete();
    }
}
