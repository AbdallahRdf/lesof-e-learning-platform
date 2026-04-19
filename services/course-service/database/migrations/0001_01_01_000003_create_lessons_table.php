<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('lessons', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('section_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->unsignedInteger('duration')->nullable();
            $table->string('resource_type');
            $table->string('resource_url');
            $table->unsignedInteger('order_index')->default(0);
            $table->boolean('is_trial_available')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lessons');
    }
};
