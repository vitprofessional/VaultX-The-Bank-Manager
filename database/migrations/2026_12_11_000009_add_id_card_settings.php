<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** কর্মীর আইডি কার্ডের লেখা — সেটিংস থেকে বদলানো যায়। */
return new class extends Migration
{
    private const COLUMNS = ['card_tagline', 'card_signatory_name', 'card_signatory_title'];

    public function up(): void
    {
        if (!Schema::hasTable('server_configs')) {
            return;
        }
        Schema::table('server_configs', function (Blueprint $table) {
            foreach (self::COLUMNS as $column) {
                if (!Schema::hasColumn('server_configs', $column)) {
                    $table->string($column)->nullable();
                }
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('server_configs')) {
            return;
        }
        Schema::table('server_configs', function (Blueprint $table) {
            foreach (self::COLUMNS as $column) {
                if (Schema::hasColumn('server_configs', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
