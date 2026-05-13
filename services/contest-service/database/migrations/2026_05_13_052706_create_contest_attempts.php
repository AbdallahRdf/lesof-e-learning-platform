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
        Schema::create('contest_attempts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('contest_id')->constrained('contests')->cascadeOnDelete();
            $table->uuid('user_id')->index();
            $table->string('attempt_type');       // AttemptType enum: trial | full
            $table->unsignedTinyInteger('score')->nullable();
            $table->string('status');           // AttemptStatus enum: in_progress | completed | abandoned | auto_submitted
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contest_attempts');
    }
};
