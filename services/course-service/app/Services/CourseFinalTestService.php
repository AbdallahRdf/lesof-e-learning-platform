<?php

namespace App\Services;

use App\Models\Course;
use App\Models\CourseFinalTest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CourseFinalTestService
{
    public function getFinalTest(Course $course): CourseFinalTest
    {
        $test = $course->finalTest;

        if (!$test) {
            throw new NotFoundHttpException('No final test defined for this course.');
        }

        return $test->load('questions.choices');
    }


    public function store(Course $course, array $data): CourseFinalTest
    {
        if (!isset($data['passing_score'])) {
            $data['passing_score'] = 80;
        }

        if (isset($data['max_retries'])) {
            $data['max_retries'] = min([$data['max_retries'], 255]);
        }

        return $course->finalTest()->create($data);
    }

    public function update(CourseFinalTest $courseFinalTest, array $data): void
    {
        if (isset($data['max_retries'])) {
            $data['max_retries'] = min([$data['max_retries'], 255]);
        }
        $courseFinalTest->update($data);
    }

    public function delete(CourseFinalTest $courseFinalTest): void
    {
        $courseFinalTest->delete();
    }
}
