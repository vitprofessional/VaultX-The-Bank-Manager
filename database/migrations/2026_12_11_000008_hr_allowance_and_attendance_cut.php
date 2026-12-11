<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * কর্মীর নির্দিষ্ট মাসিক ভাতা, আর বেতনে হাজিরার কাটার ধরন (পুরো কাটা / মাফ / অন্য অঙ্ক)।
 * attendance_deduction = আসলে যা কাটা হচ্ছে; attendance_deduction_calc = নিয়ম অনুযায়ী যা কাটার কথা।
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('staff_employees') && !Schema::hasColumn('staff_employees', 'monthly_allowance')) {
            Schema::table('staff_employees', function (Blueprint $table) {
                $table->decimal('monthly_allowance', 12, 2)->default(0);
            });
        }

        if (Schema::hasTable('payrolls')) {
            Schema::table('payrolls', function (Blueprint $table) {
                if (!Schema::hasColumn('payrolls', 'attendance_cut_mode')) {
                    $table->string('attendance_cut_mode', 10)->default('full');
                }
                if (!Schema::hasColumn('payrolls', 'attendance_deduction_calc')) {
                    $table->decimal('attendance_deduction_calc', 12, 2)->default(0);
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('payrolls', 'attendance_cut_mode')) {
            Schema::table('payrolls', fn (Blueprint $t) => $t->dropColumn(['attendance_cut_mode', 'attendance_deduction_calc']));
        }
        if (Schema::hasColumn('staff_employees', 'monthly_allowance')) {
            Schema::table('staff_employees', fn (Blueprint $t) => $t->dropColumn('monthly_allowance'));
        }
    }
};
