<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('contest_accesses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->index();
            $table->foreignUuid('contest_id')->constrained()->cascadeOnDelete();

            $table->string('source');            // AccessSource enum: payment | admin_manual
            $table->uuid('source_reference_id')->nullable();  // payment record id if source=payment, admin user_id if source=admin_manual

            $table->timestamp('granted_at')->default(now());
            $table->timestamp('revoked_at')->nullable();

            $table->string('revocation_reason')->nullable(); // AccessRevocationReason enum: admin_revoked | payment_refunded
            $table->uuid('revoked_by')->nullable();  // admin user_id — only set when revocation_reason=admin_revoked

            $table->timestamps();
            $table->softDeletes();
        });

        // Partial unique index — one active enrollment per user per course
        DB::statement('
            CREATE UNIQUE INDEX contest_accesses_user_contest_unique_active 
            ON contest_accesses (user_id, contest_id) 
            WHERE deleted_at IS NULL
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contest_accesses');
    }
};
