<?php

namespace App\Jobs;

use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\TestAttempt;
use App\Services\InternalClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;

class CourseFinalTestPassed implements ShouldQueue
{
    use Queueable, Dispatchable, InteractsWithQueue;

    public int $tries = 3;
    public int $backoff = 30;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public readonly string $attemptId,
        public readonly string $enrollmentId,
    ) {

    }

    /**
     * Execute the job.
     */
    public function handle(InternalClient $client): void
    {
        $attempt = TestAttempt::findOrFail($this->attemptId);
        $enrollment = Enrollment::with('course')->findOrFail($this->enrollmentId);

        // Idempotency check — do not issue a second certificate if one already exists
        if (Certificate::where('enrollment_id', $this->enrollmentId)->exists()) {
            return;
        }

        $userData = $client->getUserData($enrollment->user_id);
        $authData = $client->getAuthData($enrollment->user_id);

        $certificate = Certificate::create([
            'enrollment_id' => $this->enrollmentId,
            'user_id' => $enrollment->user_id,
            'certificate_code' => 'CERT-' . strtoupper(bin2hex(random_bytes(8))),
            'issued_at' => now(),
            'score' => $attempt->score,
            'first_name_snapshot' => $userData['first_name'],
            'last_name_snapshot' => $userData['last_name'],
            'course_title_snapshot' => $enrollment->course->title,
        ]);

        // Dispatch to Notification Service via RabbitMQ
        CertificateIssued::dispatch(
            email: $authData['email'],
            fullName: $userData['full_name'],
            courseTitle: $enrollment->course->title,
            downloadUrl: "/certificates/{$certificate->certificate_code}",
        )->onQueue('course.certificate.issued');
    }
}
