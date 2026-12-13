<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** সেবা আবেদন (আঙুলের ছাপ, লেনদেন সমস্যা, টিপি, ডিপিএস/এফডিআর ভাঙা) আর রেমিট্যান্স পেমেন্টের রেজিস্টার। */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('service_requests')) {
            Schema::create('service_requests', function (Blueprint $table) {
                $table->id();
                $table->date('form_date')->index();
                $table->unsignedBigInteger('account_list_id')->nullable()->index();
                $table->string('customer_name');
                $table->string('account_no', 40)->nullable();
                $table->string('mobile', 30)->nullable();
                $table->json('services');            // ['finger','transaction','tp','dps_close']
                $table->unsignedBigInteger('dps_account_id')->nullable();
                $table->string('dps_text', 120)->nullable(); // তালিকায় না থাকলে হাতে লেখা ডিপিএস/এফডিআর
                $table->json('attachments')->nullable();     // ['photo','gd'] + other
                $table->string('attachment_other', 120)->nullable();
                $table->string('note', 255)->nullable();
                $table->string('status', 20)->default('printed'); // printed, sent, done, cancelled
                $table->timestamp('sent_at')->nullable();
                $table->timestamp('done_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->string('employee_id')->nullable();
                $table->string('updated_by')->nullable();
                $table->timestamps();
                $table->index('status');
            });
        }

        if (!Schema::hasTable('remittances')) {
            Schema::create('remittances', function (Blueprint $table) {
                $table->id();
                $table->date('form_date')->index();
                $table->string('receiver_name');
                $table->string('receiver_mobile', 30)->nullable();
                $table->string('receiver_address')->nullable();
                $table->string('receiver_father')->nullable();
                $table->string('id_type', 20)->default('nid'); // nid, passport, driving, other
                $table->string('id_number', 60)->nullable();
                $table->string('reference_no', 60)->nullable()->index();
                $table->string('sender_name')->nullable();
                $table->string('sender_country', 80)->nullable();
                $table->decimal('amount', 12, 2);
                $table->string('remarks')->nullable();
                $table->string('status', 20)->default('printed'); // printed, paid, hold, cancelled
                $table->timestamp('paid_at')->nullable();
                $table->timestamp('hold_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->string('employee_id')->nullable();
                $table->string('updated_by')->nullable();
                $table->timestamps();
                $table->index('status');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('remittances');
        Schema::dropIfExists('service_requests');
    }
};
