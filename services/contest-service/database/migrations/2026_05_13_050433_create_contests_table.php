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
        Schema::create('contests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('summary');
            $table->text('description');
            $table->jsonb('requirements')->nullable();
            $table->jsonb('covered_topics')->nullable();
            $table->jsonb('tags')->nullable();
            $table->string('cover_image')->nullable();

            $table->unsignedSmallInteger('duration')->comment('in seconds');
            $table->unsignedTinyInteger('max_retries')->nullable()->comment('null means unlimited retries');
            $table->unsignedTinyInteger('passing_score')->default(80)->comment('in percent');

            $table->decimal('price', 12, 2)->nullable();
            $table->boolean('is_premium')->default(false);
            $table->boolean('has_trial')->default(false);
            $table->boolean('is_published')->default(false);

            $table->timestamps();
            $table->softDeletes();
        });

        // Add a GIN index specifically for fast tag filtering
        DB::statement('CREATE INDEX contests_tags_gin ON contests USING gin (tags)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contests');
    }
};
