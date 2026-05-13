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
        Schema::create('contest_materials', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('contest_id')->constrained('contests')->cascadeOnDelete();

            $table->string('title');
            $table->string('file_path');
            $table->string('original_filename');

            $table->unsignedBigInteger('file_size')->comment('In bytes');
            $table->unsignedSmallInteger('order_index');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contest_materials');
    }
};
