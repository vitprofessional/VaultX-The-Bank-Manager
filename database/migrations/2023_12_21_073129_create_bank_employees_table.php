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
        if (Schema::hasTable('bank_employees')) {
            return;
        }

        Schema::create('bank_employees', function (Blueprint $table) {
            $table->id();
            $table->text('name')->nullable();
            $table->text('email')->nullable();
            $table->text('mobile')->nullable();
            $table->text('nidNumber')->nullable();
            $table->text('password')->nullable();
            $table->text('employeeId')->nullable();
            $table->text('profileType')->nullable();
            $table->text('creator')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bank_employees');
    }
};
