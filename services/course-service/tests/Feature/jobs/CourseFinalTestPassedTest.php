<?php

namespace Tests\Feature\Jobs;

use App\Jobs\CertificateIssued;
use App\Jobs\CourseFinalTestPassed;
use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\TestAttempt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class CourseFinalTestPassedTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_certificate_and_dispatches_event()
    {
        Bus::fake([CertificateIssued::class]);

        $email = "johndoe@example.com";
        $firstName = "John";
        $lastName = "Doe";

        $enrollment = Enrollment::factory()->create();
        $attempt = TestAttempt::factory()->create(['enrollment_id' => $enrollment->id, 'score' => 90]);

        $job = new CourseFinalTestPassed($attempt->id, $enrollment->id, $email, $firstName, $lastName);
        app()->call([$job, 'handle']); // Allows Laravel to inject the Mocked InternalClient

        $this->assertDatabaseHas('certificates', [
            'enrollment_id' => $enrollment->id,
            'user_id' => $enrollment->user_id,
            'first_name_snapshot' => $firstName,
        ]);

        Bus::assertDispatched(CertificateIssued::class, function ($event) use ($email, $firstName, $lastName) {
            return $event->email === $email && $event->fullName === "{$firstName} {$lastName}";
        });
    }

    public function test_it_does_not_recreate_certificate_if_exists()
    {
        Bus::fake();

        $email = "johndoe@example.com";
        $firstName = "John";
        $lastName = "Doe";

        $enrollment = Enrollment::factory()->create();
        $attempt = TestAttempt::factory()->create(['enrollment_id' => $enrollment->id, 'score' => 90]);

        Certificate::factory()->create(['enrollment_id' => $enrollment->id]);

        $job = new CourseFinalTestPassed($attempt->id, $enrollment->id, $email, $firstName, $lastName);
        app()->call([$job, 'handle']);

        $this->assertEquals(1, Certificate::count());
    }
}
