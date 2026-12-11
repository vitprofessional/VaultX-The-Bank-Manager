<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * দিন ক্লোজের সময় হাতে গুনে পাওয়া ক্যাশ, হিসাবের সাথে পার্থক্য (শর্ট/ওভার) ও তার কারণ।
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('day_closings') || Schema::hasColumn('day_closings', 'counted_cash')) {
            return;
        }

        Schema::table('day_closings', function (Blueprint $table) {
            $table->decimal('counted_cash', 15, 2)->nullable()->after('eod_cash');      // গুনে পাওয়া ক্যাশ
            $table->decimal('cash_difference', 15, 2)->nullable()->after('counted_cash'); // গোনা − হিসাব (মাইনাস = শর্ট)
            $table->string('difference_note', 500)->nullable()->after('cash_difference');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('day_closings', 'counted_cash')) {
            Schema::table('day_closings', function (Blueprint $table) {
                $table->dropColumn(['counted_cash', 'cash_difference', 'difference_note']);
            });
        }
    }
};
