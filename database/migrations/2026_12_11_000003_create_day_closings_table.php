<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('day_closings')) {
            return;
        }

        Schema::create('day_closings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');          // ক্যাশিয়ার
            $table->date('close_date');
            $table->decimal('opening_balance', 15, 2)->default(0);
            $table->decimal('opening_cash', 15, 2)->default(0);
            $table->decimal('total_credit', 15, 2)->default(0);
            $table->decimal('total_debit', 15, 2)->default(0);
            $table->decimal('final_amount', 15, 2)->default(0);
            $table->decimal('eod_balance', 15, 2)->default(0);
            $table->decimal('eod_cash', 15, 2)->default(0);
            $table->unsignedBigInteger('closed_by')->nullable(); // কে ক্লোজ করল
            $table->timestamps();

            $table->unique(['employee_id', 'close_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('day_closings');
    }
};
