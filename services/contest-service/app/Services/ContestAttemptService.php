<?php

namespace App\Services;

use App\Enums\AttemptStatus;
use App\Enums\AttemptType;
use App\Models\Contest;
use App\Models\ContestAccess;
use App\Models\ContestAttempt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ContestAttemptService
{
    public function startAttempt(Contest $contest, string $userId): array
    {
        $attemptType = $this->resolveAttemptType($contest, $userId);

        $existingAttempt = ContestAttempt::where('contest_id', $contest->id)
            ->where('user_id', $userId)
            ->where('status', AttemptStatus::IN_PROGRESS)
            ->first();

        if ($existingAttempt) {
            $expiresAt = $existingAttempt->started_at->addSeconds($contest->duration);

            if (now()->greaterThan($expiresAt)) {
                $existingAttempt->update(['status' => AttemptStatus::ABANDONED]);
            } else {
                $this->loadScopedQuestions($contest, $existingAttempt->attempt_type);
                return ['attempt' => $existingAttempt, 'contest' => $contest];
            }
        }

        $this->ensureMaxRetriesNotReached($contest, $userId, $attemptType);

        $attempt = ContestAttempt::create([
            'contest_id' => $contest->id,
            'user_id' => $userId,
            'attempt_type' => $attemptType,
            'status' => AttemptStatus::IN_PROGRESS,
            'started_at' => now(),
        ]);

        $this->loadScopedQuestions($contest, $attemptType);

        return [
            'attempt' => $attempt,
            'contest' => $contest,
        ];
    }

    public function saveQuestionProgress(ContestAttempt $attempt, string $questionId, array $choiceIds): void
    {
        $key = "contest:attempt:{$attempt->id}:answers";
        
        Redis::hset($key, $questionId, json_encode($choiceIds));
        Redis::expire($key, 86400); // 24 hours
    }

    public function submitAttempt(ContestAttempt $attempt, AttemptStatus $status): ContestAttempt
    {
        if ($attempt->status !== AttemptStatus::IN_PROGRESS) {
            throw new ConflictHttpException('This attempt has already been submitted.');
        }

        if ($status === AttemptStatus::ABANDONED) {
            $attempt->update(['status' => AttemptStatus::ABANDONED]);
            return $attempt;
        }

        $contest = $attempt->contest;

        // 2 minute grace period for slow internet connections
        $expiresAt = $attempt->started_at->addSeconds($contest->duration + 120);

        if (now()->greaterThan($expiresAt)) {
            $attempt->update(['status' => AttemptStatus::ABANDONED]);
            throw new ConflictHttpException('Time limit exceeded. Attempt rejected.');
        }

        $key = "contest:attempt:{$attempt->id}:answers";
        $cachedAnswers = Redis::hgetall($key);
        
        $answers = [];
        foreach ($cachedAnswers as $questionId => $choiceIdsJson) {
            $answers[] = [
                'question_id' => $questionId,
                'choice_ids' => json_decode($choiceIdsJson, true),
            ];
        }

        return DB::transaction(function () use ($attempt, $status, $answers, $contest, $key) {

            $questions = $contest->questions()
                ->when($attempt->attempt_type === AttemptType::TRIAL, fn($query) => $query->where('is_trial_available', true))
                ->with('choices')
                ->get()
                ->keyBy('id');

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

            Redis::del($key);

            return $attempt->refresh();
        });
    }

    private function loadScopedQuestions(Contest $contest, AttemptType $attemptType): void
    {
        $contest->load([
            'questions' => function ($query) use ($attemptType) {
                $query->when($attemptType === AttemptType::TRIAL, function ($q) {
                    return $q->where('is_trial_available', true);
                });
            },
            'questions.choices'
        ]);
    }

    private function resolveAttemptType(Contest $contest, string $userId): AttemptType
    {
        if (!$contest->is_premium) {
            return AttemptType::FULL;
        }

        $hasActiveAccess = ContestAccess::where('user_id', $userId)
            ->where('contest_id', $contest->id)
            ->whereNull('revoked_at')
            ->exists();

        if ($hasActiveAccess) {
            return AttemptType::FULL;
        }

        if ($contest->has_trial) {
            return AttemptType::TRIAL;
        }

        throw new AccessDeniedHttpException('You must purchase access to this contest.');
    }

    private function ensureMaxRetriesNotReached(Contest $contest, string $userId, AttemptType $attemptType): void
    {
        if ($contest->max_retries === null) {
            return;
        }

        $attemptsCount = ContestAttempt::where('contest_id', $contest->id)
            ->where('user_id', $userId)
            ->where('attempt_type', $attemptType)
            ->count();

        if ($attemptsCount >= $contest->max_retries) {
            throw new AccessDeniedHttpException('You have exceeded the maximum number of retries.');
        }
    }

    public function getUserAttempts(Contest $contest, string $userId, int $perPage = 15)
    {
        return ContestAttempt::where('contest_id', $contest->id)
            ->where('user_id', $userId)
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function getAttemptDetails(ContestAttempt $attempt): ContestAttempt
    {
        if (!$attempt->contest) {
            throw new NotFoundHttpException('Not found.');
        }

        $attempt->load('attemptAnswers');

        return $attempt;
    }
}
