<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContestMaterial\StoreContestMaterialRequest;
use App\Http\Requests\ContestMaterial\UpdateContestMaterialRequest;
use App\Http\Resources\ContestMaterialResource;
use App\Models\Contest;
use App\Models\ContestMaterial;
use App\Services\ContestMaterialService;
use Illuminate\Support\Facades\Gate;

class ContestMaterialController extends Controller
{
    public function __construct(
        private ContestMaterialService $materialService
    ) {
    }

    public function store(StoreContestMaterialRequest $request, Contest $contest)
    {
        Gate::authorize('create', ContestMaterial::class);

        $material = $this->materialService->store($contest, $request->validated());

        return (new ContestMaterialResource($material))->response()->setStatusCode(201);
    }

    public function update(UpdateContestMaterialRequest $request, ContestMaterial $material)
    {
        Gate::authorize('update', $material);

        $material = $this->materialService->update($material, $request->validated());

        return new ContestMaterialResource($material);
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

        $url = $this->materialService->getPublicUrl($material);

        return response()->json([
            'data' => [
                'url' => $url,
                'expires_in' => 3600,
            ],
        ]);
    }
}
