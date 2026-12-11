<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** দৈনিক খরচের আলাদা খাতা: খাত ও খরচ। ক্যাশ হিসাবের সাথে সম্পর্ক নেই। */
return new class extends Migration
{
    private const DEFAULTS = ['বিদ্যুৎ বিল', 'চা-নাস্তা', 'স্টেশনারি', 'ইন্টারনেট ও ফোন', 'দোকান ভাড়া', 'যাতায়াত', 'মেরামত', 'বেতন', 'অন্যান্য'];

    public function up(): void
    {
        if (!Schema::hasTable('expense_categories')) {
            Schema::create('expense_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 80)->unique();
                $table->boolean('is_system')->default(false);
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('sort')->default(0);
                $table->timestamps();
            });

            $now = now();
            foreach (self::DEFAULTS as $i => $name) {
                DB::table('expense_categories')->insert([
                    'name' => $name,
                    'is_system' => in_array($name, ['বেতন', 'অন্যান্য'], true),
                    'is_active' => true,
                    'sort' => $i + 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        if (!Schema::hasTable('expenses')) {
            Schema::create('expenses', function (Blueprint $table) {
                $table->id();
                $table->date('expense_date')->index();
                $table->unsignedBigInteger('category_id')->index();
                $table->decimal('amount', 12, 2);
                $table->string('payee')->nullable();
                $table->string('voucher_no', 60)->nullable();
                $table->string('payment_method', 20)->default('cash');
                $table->string('receipt_path')->nullable();
                $table->text('note')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_categories');
    }
};
