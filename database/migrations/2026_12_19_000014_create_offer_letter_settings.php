<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ডিপিএস/এফডিআর অফার লেটারের রেট ও লেখা (একটাই সারি)।
 * কিস্তি ও মেয়াদপূর্তির অঙ্ক সংরক্ষণ করা হয় না — রেট থেকে প্রতিবার হিসাব হয়।
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('offer_letter_settings')) {
            return;
        }

        Schema::create('offer_letter_settings', function (Blueprint $table) {
            $table->id();
            $table->json('dps_installments')->nullable(); // [500, 1000, ...]
            $table->json('dps_highlight')->nullable();    // মোটা করে দেখানো কিস্তি
            $table->json('dps_rates')->nullable();        // [{years, rate}]
            $table->json('fdr_rates')->nullable();        // [{label, months, rate}]
            $table->unsignedInteger('fdr_base')->nullable();
            $table->json('texts')->nullable();            // বদলানো লেখা; না থাকলে ডিফল্ট
            $table->string('updated_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offer_letter_settings');
    }
};
