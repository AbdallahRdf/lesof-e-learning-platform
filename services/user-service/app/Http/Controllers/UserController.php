<?php

namespace App\Http\Controllers;

use App\Http\Requests\GetUploadUrlRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Jobs\UserAvatarUpdated;
use App\Jobs\UserProfileUpdated;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', User::class);

        $perPage = min((int) $request->query('per_page', 15), 100);
        $page = max(1, (int) $request->query('page', 1));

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

        $oldAvatarPath = $user->avatar_path;

        $user->update($data);

        if ($oldAvatarPath && isset($data['avatar_path'])) {
            UserAvatarUpdated::dispatch($oldAvatarPath)->onQueue('user.user.avatar_updated');
        }

        if ($user->wasChanged(['first_name', 'last_name'])) {
            UserProfileUpdated::dispatch($user->id, $user->first_name, $user->last_name)->onQueue('user.user.name_updated');
        }

        return new UserResource($user);
    }

    public function generateUploadUrl(GetUploadUrlRequest $request)
    {
        $extension = $request->validated('extension') ?? 'jpg';

        $path = 'users/avatars/' . Str::uuid() . '.' . $extension;

        $uploadUrl = Storage::disk('s3')->temporaryUploadUrl(
            $path,
            now()->addMinutes(15)
        );

        return response()->json([
            'upload_url' => $uploadUrl,
            'path' => $path
        ]);
    }
}