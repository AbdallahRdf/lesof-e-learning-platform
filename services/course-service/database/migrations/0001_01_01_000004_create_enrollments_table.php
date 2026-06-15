<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('enrollments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->index();
            $table->foreignUuid('course_id')->constrained()->cascadeOnDelete();

            $table->string('enrollment_type');       // EnrollmentType enum: trial | full
            $table->string('source');            // EnrollmentSource enum: free_tier | trial_tier | payment | admin_manual
            $table->uuid('source_reference_id')->nullable();  // payment record id if source=payment, admin user_id if source=admin_manual, null otherwise

            $table->timestamp('enrolled_at')->default(now());
            $table->timestamp('completed_at')->nullable();

            $table->string('termination_reason')->nullable(); // EnrollmentTerminationReason enum: user_unenrolled | admin_revoked | payment_refunded
            $table->uuid('revoked_by')->nullable();  // admin user_id — only set when termination_reason=admin_revoked

            $table->timestamps();
            $table->softDeletes();
        });

        // Partial unique index — one active enrollment per user per course
        DB::statement('
            CREATE UNIQUE INDEX enrollments_user_course_unique_active 
            ON enrollments (user_id, course_id) 
            WHERE termination_reason IS NULL
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
