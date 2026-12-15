<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('account_lists', function (Blueprint $table) {
            // আগে থেকে খোলা অ্যাকাউন্ট (শুধু সিস্টেমে তোলা) — "নতুন অ্যাকাউন্ট" গণনায় ধরা হবে না
            $table->boolean('is_legacy')->default(false)->after('employee_id');
            $table->date('opened_on')->nullable()->after('is_legacy');
        });
    }

    public function down(): void
    {
        Schema::table('account_lists', function (Blueprint $table) {
            $table->dropColumn(['is_legacy', 'opened_on']);
        });
    }
};
