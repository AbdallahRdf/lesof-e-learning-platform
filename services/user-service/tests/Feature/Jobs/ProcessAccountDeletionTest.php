<?php

namespace Tests\Feature\Jobs;

use Tests\TestCase;
use App\Models\User;
use App\Jobs\AccountDeleted;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ProcessAccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_deleted_event_deletes_the_user_profile(): void
    {
        $user = User::factory()->create();

        $job = new AccountDeleted($user->id);
        $job->handle();

        $this->assertSoftDeleted('users', [
            'id' => $user->id
        ]);
    }

    public function test_user_deleted_event_does_not_fail_if_user_is_already_deleted(): void
    {
        $fakeId = fake()->uuid();

        $job = new AccountDeleted($fakeId);
        $job->handle();

        // We just assert it passes without throwing an error (Idempotency)
        $this->assertTrue(true);
    }
}