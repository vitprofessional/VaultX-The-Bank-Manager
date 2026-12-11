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
        if (Schema::hasTable('staff_employees')) {
            return;
        }

        Schema::create('staff_employees', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('employee_code')->unique();
            $table->string('email')->nullable();
            $table->string('mobile', 30)->nullable();
            $table->string('designation')->nullable();
            $table->string('department')->nullable();
            $table->date('joined_at')->nullable();
            $table->decimal('basic_salary', 12, 2)->default(0);
            $table->string('status')->default('active');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff_employees');
    }
};
