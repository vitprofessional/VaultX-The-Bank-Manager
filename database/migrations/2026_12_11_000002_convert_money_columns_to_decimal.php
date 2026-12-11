<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * টাকার কলাম TEXT থেকে DECIMAL(15,2) করা।
 * কাজ শুরুর আগে টেবিল দুটির পূর্ণ ব্যাকআপ কপি রাখা হয়:
 *   debit_credits_backup_20261211, bank_capitals_backup_20261211
 */
return new class extends Migration
{
    private array $columns = [
        'debit_credits' => ['amount'],
        'bank_capitals' => ['ob', 'cb', 'lastBalance'],
    ];

    public function up(): void
    {
        $isMysql = in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);

        foreach ($this->columns as $tableName => $columns) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            $backup = $tableName . '_backup_20261211';
            if ($isMysql && !Schema::hasTable($backup)) {
                DB::statement("CREATE TABLE `{$backup}` AS SELECT * FROM `{$tableName}`");
            }

            foreach ($columns as $column) {
                if (!Schema::hasColumn($tableName, $column)) {
                    continue;
                }

                // কমা/স্পেস সরানো এবং খালি মানকে NULL করা
                $rows = DB::table($tableName)->select('id', $column)->whereNotNull($column)->get();
                foreach ($rows as $row) {
                    $raw = (string) $row->{$column};
                    $clean = str_replace([',', ' ', '৳'], '', trim($raw));

                    if ($clean === '') {
                        $value = null;
                    } elseif (is_numeric($clean)) {
                        $value = round((float) $clean, 2);
                    } else {
                        // সংখ্যা নয় এমন মান — ব্যাকআপ টেবিলে আসল মান থাকবে
                        Log::warning("Non-numeric value in {$tableName}.{$column} (id {$row->id}): {$raw}");
                        $value = null;
                    }

                    if ($value !== null && (string) $value === $raw) {
                        continue;
                    }

                    DB::table($tableName)->where('id', $row->id)->update([$column => $value]);
                }

                Schema::table($tableName, function (Blueprint $table) use ($column) {
                    $table->decimal($column, 15, 2)->nullable()->change();
                });
            }

            if (Schema::hasColumn($tableName, 'employee_id')) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    $table->index(['employee_id', 'created_at'], $tableName . '_employee_date_index');
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->columns as $tableName => $columns) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->dropIndex($tableName . '_employee_date_index');
            });

            foreach ($columns as $column) {
                Schema::table($tableName, function (Blueprint $table) use ($column) {
                    $table->text($column)->nullable()->change();
                });
            }
        }
    }
};
