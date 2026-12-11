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
        if (Schema::hasTable('bank_capitals')) {
            return;
        }

        Schema::create('bank_capitals', function (Blueprint $table) {
            $table->id();
            $table->text('ob')->nullable();
            $table->text('cb')->nullable();
            $table->text('lastBalance')->nullable();
            $table->string('employee_id')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bank_capitals');
    }
};
