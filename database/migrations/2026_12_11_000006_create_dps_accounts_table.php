<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ডিপিএস হিসাব: খোলা, মেয়াদপূর্তি ও বন্ধ।
 * কিস্তির হিসাব ব্যাংক নিজে রাখে, তাই এখানে কিস্তির টেবিল নেই।
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dps_accounts')) {
            return;
        }

        Schema::create('dps_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('account_list_id')->nullable()->index(); // সঞ্চয়ী হিসাব (অ্যাকাউন্ট তালিকা থেকে)
            $table->string('customer_name');
            $table->string('customer_mobile', 20)->nullable();
            $table->string('savings_ac_no', 30)->nullable();
            $table->string('dps_number', 30)->unique();
            $table->decimal('monthly_amount', 14, 2);
            $table->unsignedSmallInteger('term_months');
            $table->date('open_date');
            $table->date('first_installment_month'); // মাসের ১ তারিখ হিসেবে রাখা
            $table->unsignedTinyInteger('installment_day')->nullable();
            $table->date('maturity_date');
            $table->decimal('maturity_amount', 14, 2)->nullable(); // ব্যাংকের চার্ট দেখে হাতে লেখা
            $table->string('finger', 3)->nullable();
            $table->string('nominee_name')->nullable();
            $table->string('nominee_relation', 60)->nullable();
            $table->string('nominee_mobile', 20)->nullable();
            $table->string('status', 20)->default('running'); // running, matured, encashed, closed
            $table->date('closed_on')->nullable();
            $table->decimal('payout_amount', 14, 2)->nullable();
            $table->text('close_note')->nullable();
            $table->unsignedBigInteger('cash_entry_id')->nullable(); // নগদে টাকা দিলে ক্যাশ বইয়ের এন্ট্রি
            $table->unsignedBigInteger('closed_by')->nullable();
            $table->string('employee_id')->nullable(); // কে খুলেছেন
            $table->timestamps();

            $table->index(['status', 'maturity_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dps_accounts');
    }
};
