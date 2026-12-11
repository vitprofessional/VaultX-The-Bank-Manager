<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** অ্যাডমিন ইউজারের সক্রিয়/নিষ্ক্রিয় অবস্থা, শেষ লগইন ও সেশন সংস্করণ। */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('bank_employees')) {
            return;
        }
        Schema::table('bank_employees', function (Blueprint $table) {
            if (!Schema::hasColumn('bank_employees', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
            if (!Schema::hasColumn('bank_employees', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable();
            }
            if (!Schema::hasColumn('bank_employees', 'last_login_ip')) {
                $table->string('last_login_ip', 45)->nullable();
            }
            if (!Schema::hasColumn('bank_employees', 'session_version')) {
                $table->unsignedInteger('session_version')->default(0);
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('bank_employees')) {
            return;
        }
        Schema::table('bank_employees', function (Blueprint $table) {
            foreach (['is_active', 'last_login_at', 'last_login_ip', 'session_version'] as $column) {
                if (Schema::hasColumn('bank_employees', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
