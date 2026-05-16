<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContestAccess\AdminGrantAccessRequest;
use App\Http\Resources\ContestAccessResource;
use App\Models\ContestAccess;
use App\Services\ContestAccessService;
use Illuminate\Support\Facades\Gate;

class ContestAccessController extends Controller
{
    public function __construct(
        private ContestAccessService $accessService
    ) {
    }

    public function store(AdminGrantAccessRequest $request)
    {
        Gate::authorize('adminCreate', ContestAccess::class);

        $access = $this->accessService->adminGrant(
            $request->validated('user_id'),
            $request->validated('contest_id'),
            auth()->id()
        );

        return (new ContestAccessResource($access))->response()->setStatusCode(201);
    }

    public function destroy(ContestAccess $access)
    {
        Gate::authorize('adminDelete', ContestAccess::class);

        $this->accessService->adminRevoke($access, auth()->id());

        return response()->json(null, 204);
    }
}
