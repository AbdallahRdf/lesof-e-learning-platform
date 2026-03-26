<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', User::class);

        $perPage = min((int)$request->query('per_page', 15), 100);
        $page = max(1, (int)$request->query('page', 1));

        return UserResource::collection(User::query()->paginate($perPage, ['*'], 'page', $page));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = User::create($request->validated());

        return (new UserResource($user))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, User $user): UserResource
    {
        return new UserResource($user);
    }

    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        Gate::authorize('update', $user);

        $data = $request->validated();

        if ($request->hasFile('avatar')) {
            $oldAvatar = $user->avatar_url;
            $data['avatar_url'] = $request->file('avatar')->store('avatars', 'public');
            unset($data['avatar']);

            $user->update($data);

            if ($oldAvatar) {
                Storage::disk('public')->delete($oldAvatar);
            }
        }
        else {
            $user->update($data);
        }

        return new UserResource($user);
    }

    public function destroy(Request $request, User $user): Response
    {
        Gate::authorize('delete', $user);

        DB::transaction(function () use ($user) {
            $avatar = $user->avatar_url;

            $user->delete();

            if ($avatar) {
                Storage::disk('public')->delete($avatar);
            }
        });

        return response()->noContent();
    }
}