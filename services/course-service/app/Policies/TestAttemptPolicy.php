<?php

namespace App\Policies;

use App\Models\TestAttempt;
use Illuminate\Auth\GenericUser;

class TestAttemptPolicy
{
    public function submit(GenericUser $user, TestAttempt $attempt): bool
    {
        return $attempt->enrollment->user_id === $user->id;
    }

    public function view(GenericUser $user, TestAttempt $attempt): bool
    {
        return $attempt->enrollment->user_id === $user->id;
    }
}
