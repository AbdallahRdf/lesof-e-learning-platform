<?php

namespace Tests\Feature\Jobs;

use App\Jobs\CertificateIssued;
use App\Jobs\CourseFinalTestPassed;
use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\TestAttempt;
use App\Services\InternalClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Bus;
use Mockery\MockInterface;
use Tests\TestCase;

class CourseFinalTestPassedTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_certificate_and_dispatches_event()
    {
        Bus::fake([CertificateIssued::class]);

        $enrollment = Enrollment::factory()->create();
        $attempt = TestAttempt::factory()->create(['enrollment_id' => $enrollment->id, 'score' => 90]);

        $this->mock(InternalClient::class, function (MockInterface $mock) use ($enrollment) {
            $mock->shouldReceive('getUserData')
                ->with($enrollment->user_id)
                ->once()
                ->andReturn(['first_name' => 'John', 'last_name' => 'Doe', 'full_name' => 'John Doe']);

            $mock->shouldReceive('getAuthData')
                ->with($enrollment->user_id)
                ->once()
                ->andReturn(['email' => 'john@example.com']);
        });

        $job = new CourseFinalTestPassed($attempt->id, $enrollment->id);
        app()->call([$job, 'handle']); // Allows Laravel to inject the Mocked InternalClient

        $this->assertDatabaseHas('certificates', [
            'enrollment_id' => $enrollment->id,
            'user_id' => $enrollment->user_id,
            'first_name_snapshot' => 'John',
        ]);

        Bus::assertDispatched(CertificateIssued::class, function ($event) {
            return $event->email === 'john@example.com' && $event->fullName === 'John Doe';
        });
    }

    public function test_it_does_not_recreate_certificate_if_exists()
    {
        Bus::fake();

        $enrollment = Enrollment::factory()->create();
        $attempt = TestAttempt::factory()->create(['enrollment_id' => $enrollment->id, 'score' => 90]);

        $certificate = Certificate::factory()->create(['enrollment_id' => $enrollment->id]);

        $job = new CourseFinalTestPassed($attempt->id, $enrollment->id);
        app()->call([$job, 'handle']);

        $this->assertEquals(1, Certificate::count());
    }
}
