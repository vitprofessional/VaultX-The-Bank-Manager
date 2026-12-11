<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * অ্যাকাউন্টের ফর্ম (এটিএম, চেক বই, ডরমেন্ট) আর ফর্ম রেজিস্টার।
 * সেটিংসে ফর্মের ডিফল্ট, কার্ডের যোগাযোগের সময় আর অফিস সময়।
 */
return new class extends Migration
{
    private const CONFIG_COLUMNS = [
        'outlet_account_no' => 'string',
        'seal_text' => 'string',
        'contact_hours' => 'string',
        'atm_receiving_branch' => 'string',
        'cheque_base_branch' => 'string',
        'cheque_collection_branch' => 'string',
        'cheque_default_leaves' => 'integer',
        'office_start' => 'string',
        'late_after_minutes' => 'integer',
        'office_end' => 'string',
        'weekly_off' => 'string',
    ];

    public function up(): void
    {
        if (Schema::hasTable('server_configs')) {
            Schema::table('server_configs', function (Blueprint $table) {
                foreach (self::CONFIG_COLUMNS as $column => $type) {
                    if (!Schema::hasColumn('server_configs', $column)) {
                        $type === 'integer'
                            ? $table->unsignedSmallInteger($column)->nullable()
                            : $table->string($column)->nullable();
                    }
                }
            });
        }

        if (!Schema::hasTable('account_forms')) {
            Schema::create('account_forms', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('account_list_id')->nullable()->index();
                $table->string('form_type', 30);
                $table->date('form_date');
                $table->json('data'); // প্রিন্টের সময়ের সব তথ্য, যাতে পরে আবার একই রকম প্রিন্ট হয়
                $table->string('status', 20)->default('printed'); // printed, sent, arrived, done, cancelled
                $table->timestamp('sent_at')->nullable();
                $table->timestamp('arrived_at')->nullable();
                $table->timestamp('done_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->string('employee_id')->nullable();
                $table->string('updated_by')->nullable();
                $table->timestamps();

                $table->index(['status', 'form_type']);
                $table->index('form_date');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('account_forms');

        if (Schema::hasTable('server_configs')) {
            Schema::table('server_configs', function (Blueprint $table) {
                foreach (array_keys(self::CONFIG_COLUMNS) as $column) {
                    if (Schema::hasColumn('server_configs', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
