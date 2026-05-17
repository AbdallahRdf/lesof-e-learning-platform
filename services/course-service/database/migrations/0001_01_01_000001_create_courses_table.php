<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('summary');
            $table->text('description');
            $table->jsonb('requirements')->nullable();
            $table->jsonb('skills')->nullable();
            $table->jsonb('tags')->nullable();
            $table->string('cover_image')->nullable();
            $table->unsignedInteger('duration')->nullable();
            $table->decimal('price', 12, 2)->nullable();
            $table->boolean('is_premium')->default(false);
            $table->boolean('has_trial')->default(false);
            $table->boolean('is_published')->default(false);

            $table->timestamps();
            $table->softDeletes();
        });

        // Add a GIN index specifically for fast tag filtering
        DB::statement('CREATE INDEX courses_tags_gin ON courses USING gin (tags)');
    }

    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
