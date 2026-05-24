<?php

namespace App\Http\Controllers;

use App\Http\Requests\Contest\StoreContestRequest;
use App\Http\Requests\Contest\UpdateContestRequest;
use App\Http\Requests\GetContestUploadUrlRequest;
use App\Http\Resources\AdminContestResource;
use App\Http\Resources\ContestResource;
use App\Models\Contest;
use App\Services\ContestService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ContestController extends Controller
{
    public function __construct(
        public ContestService $contestService
    ) {
    }

    /**
     * Display a listing of the resource.
     */
    public function getPublishedContests(Request $request): AnonymousResourceCollection
    {
        $perPage = min($request->query('per_page', 16), 50);
        $filters = $request->only(['search', 'tags']);

        return ContestResource::collection(
            $this->contestService->getPublishedContests($filters, $perPage)
        );
    }

    /**
     * Display a listing of the admin catalog.
     */
    public function getAdminCatalog(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAdminCatalog', Contest::class);

        $perPage = min($request->query('per_page', 16), 50);
        $filters = $request->only(['search', 'tags', 'published', 'trashed', 'with_trashed']);

        return AdminContestResource::collection(
            $this->contestService->getAdminCatalog($filters, $perPage)
        );
    }

    public function getContestUploadUrl(GetContestUploadUrlRequest $request)
    {
        Gate::authorize('getContestUploadUrl', Contest::class);

        $extension = $request->validated('extension') ?? 'jpg';

        return response()->json(
            $this->contestService->getContestUploadUrl($extension)
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreContestRequest $request)
    {
        Gate::authorize('create', Contest::class);

        $contest = $this->contestService->store($request->validated());

        return (new AdminContestResource($contest))->response()->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function showPublishedContest(Contest $contest)
    {
        return new ContestResource(
            $this->contestService->getContestDetails($contest)
        );
    }

    /**
     * Display the specified resource for admin.
     */
    public function showForAdmin(Contest $contest)
    {
        Gate::authorize('view', $contest);

        return new AdminContestResource(
            $this->contestService->showForAdmin($contest)
        );
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateContestRequest $request, Contest $contest)
    {
        Gate::authorize('update', $contest);

        $contest = $this->contestService->update($contest, $request->validated());

        return new AdminContestResource($contest);
    }

    /**
     * Soft-delete the specified resource.
     */
    public function destroy(Contest $contest)
    {
        Gate::authorize('delete', $contest);

        $this->contestService->delete($contest);

        return response()->json(null, 204);
    }

    /**
     * Restore a soft-deleted resource.
     */
    public function restore(string $contestSlug)
    {
        Gate::authorize('restore', Contest::class);

        return new AdminContestResource(
            $this->contestService->restore($contestSlug)
        );
    }

    /**
     * Permanently delete the specified resource.
     */
    public function forceDelete(string $contestSlug)
    {
        Gate::authorize('forceDelete', Contest::class);

        $this->contestService->forceDelete($contestSlug);

        return response()->json(null, 204);
    }
}
