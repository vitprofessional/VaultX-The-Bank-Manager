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
        // আগে থেকেই থাকলে আবার তৈরি করার চেষ্টা না করা (লোকাল/সার্ভার ডাটাবেস অমিল হলে)
        if (Schema::hasColumn('staff_employees', 'avatar_path')) {
            return;
        }

        Schema::table('staff_employees', function (Blueprint $table) {
            $table->string('avatar_path')->nullable()->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('staff_employees', function (Blueprint $table) {
            $table->dropColumn('avatar_path');
        });
    }
};
