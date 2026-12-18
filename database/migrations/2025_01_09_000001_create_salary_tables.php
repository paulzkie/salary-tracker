<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Create salary table if it doesn't exist
        if (!Schema::hasTable('salary_tbl')) {
            Schema::create('salary_tbl', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->date('date_wage');
                $table->decimal('amount', 10, 2);
                $table->string('description')->nullable();
                $table->timestamps();

                $table->foreign('user_id')->references('id')->on('user_tbl')->onDelete('cascade');
                $table->index('user_id');
                $table->index('date_wage');
            });
        }

        // Create salary total date day table if it doesn't exist
        if (!Schema::hasTable('salary_total_date_day_tbl')) {
            Schema::create('salary_total_date_day_tbl', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->date('date');
                $table->decimal('total_amount', 10, 2);
                $table->timestamps();

                $table->foreign('user_id')->references('id')->on('user_tbl')->onDelete('cascade');
                $table->index('user_id');
                $table->index('date');
                $table->unique(['user_id', 'date']);
            });
        }

        // Create banned word table if it doesn't exist
        if (!Schema::hasTable('banned_word_tbl')) {
            Schema::create('banned_word_tbl', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('created_by');
                $table->string('word')->unique();
                $table->text('description')->nullable();
                $table->timestamps();

                $table->foreign('created_by')->references('id')->on('user_tbl')->onDelete('cascade');
                $table->index('created_by');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('banned_word_tbl');
        Schema::dropIfExists('salary_total_date_day_tbl');
        Schema::dropIfExists('salary_tbl');
    }
};
