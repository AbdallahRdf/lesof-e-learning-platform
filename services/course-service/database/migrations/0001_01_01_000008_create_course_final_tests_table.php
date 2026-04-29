<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('course_final_tests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('course_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('duration')->comment('in seconds');
            $table->unsignedTinyInteger('max_retries')->nullable()->comment('null means unlimited retries');
            $table->unsignedTinyInteger('passing_score')->default(80)->comment('in percent');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_final_tests');
    }
};
