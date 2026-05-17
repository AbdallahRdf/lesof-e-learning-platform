<?php

namespace App\Services;

use App\Enums\AttemptType;
use App\Models\Contest;
use App\Models\ContestAccess;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ContestService
{
    public function getPublishedContests(array $filters, int $perPage): CursorPaginator
    {
        return Contest::query()
            ->select(['id', 'title', 'slug', 'summary', 'cover_image', 'duration', 'is_premium', 'has_trial', 'price', 'passing_score', 'tags', 'created_at'])
            ->where('is_published', true)
            ->filter($filters)
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->cursorPaginate($perPage);
    }

    public function getAdminCatalog(array $filters, int $perPage)
    {
        $query = Contest::query();

        if (($filters['trashed'] ?? null) === 'true') {
            $query->onlyTrashed();
        } elseif (($filters['with_trashed'] ?? null) === 'true') {
            $query->withTrashed();
        }

        // Evaluate publication status matrix filters
        if (isset($filters['published'])) {
            $query->where('is_published', filter_var($filters['published'], FILTER_VALIDATE_BOOLEAN));
        }

        return $query
            ->select(['id', 'title', 'slug', 'summary', 'cover_image', 'duration', 'is_premium', 'has_trial', 'price', 'passing_score', 'tags', 'is_published', 'created_at', 'deleted_at'])
            ->filter($filters)
            ->orderBy('id', 'desc')
            ->paginate($perPage);
    }

    public function getContestDetails(Contest $contest): Contest
    {
        if (!$contest->is_published) {
            throw new NotFoundHttpException('Contest not found.');
        }

        $userId = auth()->id();

        $contest->loadCount('questions')->load('materials');

        $access = null;
        if ($userId) {
            if (!$contest->is_premium) {
                $access = AttemptType::FULL->value;
            } else {
                $hasPaidAccess = ContestAccess::where('user_id', $userId)
                    ->where('contest_id', $contest->id)
                    ->exists();

                if ($hasPaidAccess) {
                    $access = AttemptType::FULL->value;
                } elseif ($contest->has_trial) {
                    $access = AttemptType::TRIAL->value;
                }
            }
        }

        if ($access !== null) {
            $contest->load([
                'attempts' => function ($query) use ($userId) {
                    $query->where('user_id', $userId)
                        ->latest()
                        ->take(5);
                }
            ]);
        }

        return $contest->setAttribute('access_type', $access);
    }

    public function showForAdmin(Contest $contest)
    {
        return $contest->loadCount('questions')->load('materials');
    }

    public function store(array $data): Contest
    {
        $imagePath = isset($data['cover_image'])
            ? $data['cover_image']->store('contest-covers', 'public')
            : null;

        $slug = $this->generateUniqueSlug($data['title']);

        return Contest::create([
            'title' => $data['title'],
            'slug' => $slug,
            'summary' => $data['summary'],
            'description' => $data['description'],
            'requirements' => $data['requirements'] ?? null,
            'covered_topics' => $data['covered_topics'] ?? null,
            'tags' => $data['tags'] ?? null,
            'cover_image' => $imagePath,
            'is_premium' => $data['is_premium'],
            'price' => $data['price'] ?? null,
            'has_trial' => $data['has_trial'] ?? false,
            'passing_score' => $data['passing_score'] ?? 80,
            'max_retries' => isset($data['max_retries']) ? min([$data['max_retries'], 255]) : null,
            'duration' => $data['duration']
        ]);
    }

    public function update(Contest $contest, array $data): Contest
    {
        if (isset($data['cover_image'])) {
            $this->deleteCoverImage($contest);
            $data['cover_image'] = $data['cover_image']->store('contest-covers', 'public');
        }

        // Re-generate slug only when the title changes
        if (isset($data['title']) && $data['title'] !== $contest->title) {
            $data['slug'] = $this->generateUniqueSlug($data['title']);
        }

        if (isset($data['max_retries'])) {
            $data['max_retries'] = min([$data['max_retries'], 255]);
        }

        $contest->update($data);

        return $contest->refresh();
    }

    public function delete(Contest $contest): void
    {
        $contest->delete();
    }

    public function restore(string $courseSlug): Contest
    {
        $contest = Contest::onlyTrashed()->where('slug', $courseSlug)->firstOrFail();

        $contest->restore();

        return $contest->refresh();
    }

    public function forceDelete(string $contestSlug): void
    {
        $contest = Contest::onlyTrashed()->where('slug', $contestSlug)->firstOrFail();

        $this->deleteCoverImage($contest);

        $filePaths = $contest->materials()
            ->pluck('file_path')
            ->toArray();

        if (!empty($filePaths)) {
            Storage::disk('local')->delete($filePaths);
        }
        $contest->forceDelete();
    }

    public function generateUniqueSlug(string $title): string
    {
        $slug = Str::slug($title);

        if (Contest::where('slug', $slug)->exists()) {
            $slug = $slug . '-' . Str::lower(Str::random(5));
        }

        return $slug;
    }

    private function deleteCoverImage(Contest $contest): void
    {
        if ($contest->cover_image && Storage::disk('public')->exists($contest->cover_image)) {
            Storage::disk('public')->delete($contest->cover_image);
        }
    }
}