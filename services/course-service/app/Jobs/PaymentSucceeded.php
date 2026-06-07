<?php

namespace App\Jobs;

use App\Enums\EnrollmentSource;
use App\Enums\EnrollmentType;
use App\Enums\PurchasableType;
use App\Models\Enrollment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;

class PaymentSucceeded implements ShouldQueue
{
    use Queueable, Dispatchable, InteractsWithQueue;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(
        public readonly string $paymentId,
        public readonly string $userId,
        public readonly string $purchasableType,
        public readonly string $purchasableId,
        public readonly array $metadata,
    ) {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if ($this->purchasableType !== PurchasableType::COURSE->value) {
            return;
        }

        DB::transaction(function () {
            $enrollment = Enrollment::where('user_id', $this->userId)
                ->where('course_id', $this->purchasableId)
                ->whereNull('revoked_by')
                ->first();

            if ($enrollment) {
                if ($enrollment->source === EnrollmentSource::PAYMENT || $enrollment->source === EnrollmentSource::ADMIN_MANUAL) {
                    return;
                }

                $enrollment->update([
                    'enrollment_type' => EnrollmentType::FULL,
                    'source' => EnrollmentSource::PAYMENT,
                    'source_reference_id' => $this->paymentId,
                ]);
            } else {
                Enrollment::create([
                    'user_id' => $this->userId,
                    'course_id' => $this->purchasableId,
                    'enrollment_type' => EnrollmentType::FULL,
                    'source' => EnrollmentSource::PAYMENT,
                    'source_reference_id' => $this->paymentId,
                    'enrolled_at' => now(),
                ]);
            }

            CourseEnrollmentCreatedFromPayment::dispatch($this->metadata)->onQueue('course.enrollment.created.payment');
        });
    }
}
