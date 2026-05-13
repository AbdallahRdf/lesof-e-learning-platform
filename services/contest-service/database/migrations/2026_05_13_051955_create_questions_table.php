<?php

use App\Enums\QuestionType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('contest_id')->constrained('contests')->cascadeOnDelete();
            $table->text('question_text');
            $table->unsignedSmallInteger('weight')->default(1);
            $table->boolean('is_trial_available')->default(false);
            $table->string('question_type')->default(QuestionType::SINGLE_CHOICE->value);
            $table->unsignedSmallInteger('order_index');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
