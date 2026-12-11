<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * পুরনো ডাটাবেসে (যেমন লোকাল কপি) কিছু কলাম না থাকলে যোগ করে দেয়।
 * সব ঠিক থাকলে এটি কিছুই করে না।
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['bank_capitals', 'debit_credits', 'account_lists'] as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'employee_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->string('employee_id')->nullable();
                });
            }
        }

        if (!Schema::hasTable('server_configs')) {
            Schema::create('server_configs', function (Blueprint $table) {
                $table->id();
                foreach ([
                    'business_name', 'location', 'business_id', 'license_no', 'establish_date', 'chairman',
                    'contact_number', 'email', 'bank_name', 'linked_branch', 'thana', 'district',
                    'branch_district', 'routing_number', 'swift_code', 'helpline', 'bank_logo',
                    'logo_2', 'logo_3', 'status', 'employee_id',
                ] as $column) {
                    $table->string($column)->nullable();
                }
                $table->timestamps();
            });
        }

        if (Schema::hasTable('bank_capitals') && !Schema::hasColumn('bank_capitals', 'lastBalance')) {
            Schema::table('bank_capitals', function (Blueprint $table) {
                $table->text('lastBalance')->nullable();
            });
        }

        if (Schema::hasTable('bank_employees')) {
            foreach (['mobile', 'nidNumber', 'creator'] as $column) {
                if (!Schema::hasColumn('bank_employees', $column)) {
                    Schema::table('bank_employees', function (Blueprint $table) use ($column) {
                        $table->text($column)->nullable();
                    });
                }
            }
        }
    }

    public function down(): void
    {
        // মেরামতি মাইগ্রেশন — রোলব্যাকে কিছু মোছা হবে না
    }
};
