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
        Schema::create('payments', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->uuid('user_id');
            $table->string('user_email');
            $table->string('user_first_name');
            $table->string('user_last_name');

            $table->string('purchasable_type');
            $table->uuid('purchasable_id');
            $table->string('purchasable_title');
            $table->string('purchasable_slug');

            $table->decimal('amount', 12, 2);
            $table->string('currency');

            $table->string('status');
            $table->uuidMorphs('payment_method');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
