<?php

use App\Enums\QuestionType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('test_id')->constrained('course_final_tests')->cascadeOnDelete();
            $table->text('question_text');
            $table->unsignedSmallInteger('weight')->default(1);
            $table->string('question_type')->default(QuestionType::SINGLE_CHOICE->value);
            $table->unsignedSmallInteger('order_index');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
