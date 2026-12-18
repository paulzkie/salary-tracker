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
        Schema::table('user_tbl', function (Blueprint $table) {
            // Add google_id if it doesn't exist
            if (!Schema::hasColumn('user_tbl', 'google_id')) {
                $table->string('google_id', 50)->nullable()->after('password');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_tbl', function (Blueprint $table) {
            if (Schema::hasColumn('user_tbl', 'google_id')) {
                $table->dropColumn('google_id');
            }
        });
    }
};
