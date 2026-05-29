<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('certificates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('enrollment_id')->nullable()->constrained()->onDelete('set null');
            $table->uuid('user_id')->index();
            $table->string('certificate_code', 32)->unique();
            $table->timestamp('issued_at');
            $table->unsignedSmallInteger('score');
            $table->string('first_name_snapshot');
            $table->string('last_name_snapshot');
            $table->string('course_title_snapshot');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};
