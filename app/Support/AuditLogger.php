<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * কে কখন কী তৈরি/বদল/মুছেছে তার রেকর্ড রাখে।
 */
class AuditLogger
{
    private static ?bool $tableExists = null;

    public static function log(string $action, ?Model $subject = null, ?array $old = null, ?array $new = null, ?string $description = null): void
    {
        try {
            if (self::$tableExists === null) {
                self::$tableExists = Schema::hasTable('audit_logs');
            }
            if (!self::$tableExists) {
                return;
            }

            $employee = CurrentEmployee::get();
            $request = request();

            AuditLog::create([
                'employee_id' => $employee?->id,
                'employee_name' => $employee?->name,
                'employee_role' => $employee ? (int) $employee->profileType : null,
                'action' => $action,
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id' => $subject?->getKey(),
                'description' => $description,
                'old_values' => $old ? self::clean($old) : null,
                'new_values' => $new ? self::clean($new) : null,
                'ip_address' => $request?->ip(),
                'user_agent' => $request ? substr((string) $request->userAgent(), 0, 255) : null,
            ]);
        } catch (\Throwable $e) {
            // অডিট লগ ব্যর্থ হলেও মূল কাজ যেন না আটকায়
            Log::warning('Audit log failed: ' . $e->getMessage());
        }
    }

    /**
     * পাসওয়ার্ড ও অপ্রয়োজনীয় ফিল্ড বাদ দেওয়া।
     */
    private static function clean(array $values): array
    {
        unset($values['password'], $values['login_password'], $values['remember_token'], $values['updated_at']);

        return $values;
    }
}
