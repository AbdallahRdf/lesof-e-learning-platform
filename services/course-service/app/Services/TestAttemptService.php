<?php

namespace App\Services;

use App\Enums\AttemptStatus;
use App\Enums\EnrollmentSource;
use App\Jobs\CourseFinalTestPassed;
use App\Models\Course;
use App\Models\CourseFinalTest;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\TestAttempt;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class TestAttemptService
{
    public function startAttempt(Course $course, string $userId): array
    {
        $test = $course->finalTest;

        if (!$test) {
            throw new NotFoundHttpException('No final test defined for this course.');
        }

        $enrollment = Enrollment::where('user_id', $userId)
            ->where('course_id', $course->id)
            ->first();

        if (!$enrollment) {
            throw new AccessDeniedHttpException('You must be enrolled in this course.');
        }

        if ($enrollment->source !== EnrollmentSource::ADMIN_MANUAL && $enrollment->source !== EnrollmentSource::PAYMENT) {
            throw new AccessDeniedHttpException('You must purchase access to the course final test');
        }

        $existingAttempt = TestAttempt::where('enrollment_id', $enrollment->id)
            ->where('test_id', $test->id)
            ->where('status', AttemptStatus::IN_PROGRESS)
            ->first();

        if ($existingAttempt) {
            $expiresAt = $existingAttempt->started_at->addSeconds($test->duration);

            if (now()->greaterThan($expiresAt)) {
                $existingAttempt->update(['status' => AttemptStatus::ABANDONED]);
            } else {
                $test->load('questions.choices');
                return ['attempt' => $existingAttempt, 'test' => $test];
            }
        }

        $this->ensureAllLessonsCompleted($enrollment, $course);

        $this->ensureMaxRetriesNotReached($enrollment, $test);

        $attempt = TestAttempt::create([
            'enrollment_id' => $enrollment->id,
            'test_id' => $test->id,
            'status' => AttemptStatus::IN_PROGRESS,
            'started_at' => now(),
        ]);

        $test->load('questions.choices');

        return [
            'attempt' => $attempt,
            'test' => $test,
        ];
    }

    public function submitAttempt(TestAttempt $attempt, AttemptStatus $status, array $answers): TestAttempt
    {
        if ($attempt->status !== AttemptStatus::IN_PROGRESS) {
            throw new ConflictHttpException('This attempt has already been submitted.');
        }

        if ($status === AttemptStatus::ABANDONED) {
            $attempt->update(['status' => AttemptStatus::ABANDONED]);
            return $attempt;
        }

        $test = $attempt->test;

        // 2 minute grace period for slow internet connections
        $expiresAt = $attempt->started_at->addSeconds($test->duration + 120);

        if (now()->greaterThan($expiresAt)) {
            $attempt->update(['status' => AttemptStatus::ABANDONED]);
            throw new ConflictHttpException('Time limit exceeded. Attempt rejected.');
        }

        return DB::transaction(function () use ($attempt, $status, $answers, $test) {
            $questions = $test->questions()->with('choices')->get()->keyBy('id');
            $totalWeight = $questions->sum('weight');
            $earnedWeight = 0;
            $attemptAnswers = [];

            foreach ($answers as $answer) {
                $questionId = $answer['question_id'];
                $submittedChoiceIds = $answer['choice_ids'];

                $question = $questions->get($questionId);
                if (!$question) {
                    continue;
                }

                $correctChoiceIds = $question->choices->where('is_correct', true)->pluck('id')->toArray();

                $isQuestionCorrect = empty(array_diff($correctChoiceIds, $submittedChoiceIds)) &&
                    empty(array_diff($submittedChoiceIds, $correctChoiceIds));

                if ($isQuestionCorrect) {
                    $earnedWeight += $question->weight;
                }

                foreach ($submittedChoiceIds as $choiceId) {
                    $choice = $question->choices->firstWhere('id', $choiceId);

                    if (!$choice) {
                        continue;
                    }

                    $attemptAnswers[] = [
                        'id' => (string) Str::uuid7(),
                        'attempt_id' => $attempt->id,
                        'question_id' => $questionId,
                        'choice_id' => $choiceId,
                        'question_text_snapshot' => $question->question_text,
                        'choice_text_snapshot' => $choice->choice_text,
                        'is_correct' => $choice->is_correct,
                    ];
                }
            }

            DB::table("attempt_answers")->insert($attemptAnswers);

            $score = $totalWeight > 0
                ? (int) round(($earnedWeight / $totalWeight) * 100)
                : 0;

            $attempt->update([
                'score' => $score,
                'status' => $status,
                'completed_at' => now(),
            ]);

            // if user passed the test and he has no certificate then issue one
            if ($score >= $test->passing_score && !$attempt->enrollment->certificate) {
                CourseFinalTestPassed::dispatch(
                    $attempt->id,
                    $attempt->enrollment_id,
                    Auth::user()->email,
                    Auth::user()->first_name,
                    Auth::user()->last_name
                )->onQueue('course.test.passed');
            }

            return $attempt->refresh();
        });
    }

    private function ensureAllLessonsCompleted(Enrollment $enrollment, Course $course): void
    {
        $totalLessons = Lesson::whereIn(
            'section_id',
            $course->sections()->select('id')
        )->count();

        if ($totalLessons === 0) {
            return;
        }

        $completedLessons = LessonProgress::where('enrollment_id', $enrollment->id)
            ->whereNotNull('completed_at')
            ->count();

        if ($completedLessons < $totalLessons) {
            throw new AccessDeniedHttpException(
                "You must complete all lessons before taking the final test. ($completedLessons/$totalLessons completed)"
            );
        }
    }

    private function ensureMaxRetriesNotReached(Enrollment $enrollment, CourseFinalTest $test)
    {
        $attemptsCount = $enrollment->testAttempts()->count();

        if ($test->max_retries !== null && $attemptsCount >= $test->max_retries) {
            throw new AccessDeniedHttpException("You have exceeded the maximum number of retries.");
        }
    }

    public function getUserAttempts(Course $course, string $userId, int $perPage = 15)
    {
        $test = $course->finalTest;

        if (!$test) {
            throw new NotFoundHttpException('No final test defined for this course.');
        }

        $enrollment = Enrollment::where('user_id', $userId)
            ->where('course_id', $course->id)
            ->first();

        if (!$enrollment) {
            throw new AccessDeniedHttpException('You must be enrolled in this course.');
        }

        return TestAttempt::where('enrollment_id', $enrollment->id)
            ->where('test_id', $test->id)
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function getAttemptDetails(TestAttempt $attempt): TestAttempt
    {
        if (!$attempt->test || !$attempt->test->course) {
            throw new NotFoundHttpException('No found.');
        }

        $attempt->load('attemptAnswers');

        return $attempt;
    }
}
