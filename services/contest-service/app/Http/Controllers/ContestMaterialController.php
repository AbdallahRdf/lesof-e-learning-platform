<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContestMaterial\StoreContestMaterialRequest;
use App\Http\Resources\ContestMaterialResource;
use App\Models\Contest;
use App\Models\ContestMaterial;
use App\Services\ContestMaterialService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ContestMaterialController extends Controller
{
    public function __construct(
        private ContestMaterialService $materialService
    ) {
    }

    public function getMaterialUploadUrl(Request $request)
    {
        Gate::authorize('getMaterialUploadUrl', ContestMaterial::class);

        return response()->json(
            $this->materialService->getMaterialUploadUrl()
        );
    }

    public function store(StoreContestMaterialRequest $request, Contest $contest)
    {
        Gate::authorize('create', ContestMaterial::class);

        $material = $this->materialService->store($contest, $request->validated());

        return (new ContestMaterialResource($material))->response()->setStatusCode(201);
    }

    public function destroy(ContestMaterial $material)
    {
        Gate::authorize('delete', $material);

        $this->materialService->delete($material);

        return response()->json(null, 204);
    }

    public function publicUrl(ContestMaterial $material)
    {
        Gate::authorize('view', $material);

        return response()->json(
            $this->materialService->getPublicUrl($material)
        );
    }
}
