<?php

namespace App\Support;

/** অডিট লগের কাজ, মডিউল ও ধরনের বাংলা নাম। */
class AuditLabels
{
    public const ROLES = [1 => 'Super Admin', 2 => 'General Admin', 3 => 'Manager', 4 => 'Cashier'];

    public const ACTIONS = [
        'auth.login' => 'লগইন',
        'auth.login_failed' => 'ব্যর্থ লগইন',
        'auth.login_blocked' => 'নিষ্ক্রিয় ইউজারের লগইন',
        'auth.logout' => 'লগআউট',
        'capital.create' => 'দৈনিক হিসাব তৈরি',
        'capital.update' => 'দৈনিক হিসাব পরিবর্তন',
        'debit_credit.create' => 'লেনদেন যোগ',
        'debit_credit.update' => 'লেনদেন পরিবর্তন',
        'debit_credit.delete' => 'লেনদেন মোছা',
        'account.create' => 'অ্যাকাউন্ট তৈরি',
        'account.update' => 'অ্যাকাউন্ট পরিবর্তন',
        'account.delete' => 'অ্যাকাউন্ট মোছা',
        'account_form.create' => 'অ্যাকাউন্ট ফর্ম তৈরি',
        'account_form.status' => 'অ্যাকাউন্ট ফর্মের অবস্থা বদল',
        'dps.create' => 'ডিপিএস খোলা',
        'dps.update' => 'ডিপিএস পরিবর্তন',
        'dps.close' => 'ডিপিএস বন্ধ',
        'dps.reopen' => 'ডিপিএস আবার চালু',
        'dps.delete' => 'ডিপিএস মোছা',
        'offer_letter.update' => 'অফার লেটারের রেট পরিবর্তন',
        'day.close' => 'দিন ক্লোজ',
        'day.reopen' => 'দিন রিওপেন',
        'staff.create' => 'কর্মী যোগ',
        'staff.update' => 'কর্মীর তথ্য পরিবর্তন',
        'staff.delete' => 'কর্মী মোছা',
        'staff.device_reset' => 'কর্মীর কম্পিউটার যুক্ততা রিসেট',
        'attendance.create' => 'হাজিরা যোগ',
        'attendance.update' => 'হাজিরা পরিবর্তন',
        'attendance.delete' => 'হাজিরা মোছা',
        'payroll.create' => 'বেতন তৈরি',
        'payroll.reopen' => 'বেতন আবার খোলা',
        'payroll.delete' => 'বেতন মোছা',
        'employee.create' => 'ইউজার তৈরি',
        'employee.update' => 'ইউজার পরিবর্তন',
        'employee.delete' => 'ইউজার মোছা',
        'employee.deactivate' => 'ইউজার নিষ্ক্রিয়',
        'employee.activate' => 'ইউজার সক্রিয়',
        'employee.password_reset' => 'পাসওয়ার্ড রিসেট',
        'employee.password_change' => 'পাসওয়ার্ড পরিবর্তন',
        'employee.profile_update' => 'প্রোফাইল পরিবর্তন',
        'employee.register_first_admin' => 'প্রথম সুপার অ্যাডমিন তৈরি',
        'expense.create' => 'খরচ যোগ',
        'expense.update' => 'খরচ সংশোধন',
        'expense.delete' => 'খরচ বাতিল',
        'service_request.create' => 'সেবা আবেদন তৈরি',
        'service_request.status' => 'সেবা আবেদনের অবস্থা বদল',
        'remittance.create' => 'রেমিট্যান্স ফর্ম তৈরি',
        'remittance.status' => 'রেমিট্যান্সের অবস্থা বদল',
        'expense_category.create' => 'খরচের খাত যোগ',
        'expense_category.update' => 'খরচের খাতের নাম বদল',
        'expense_category.activate' => 'খরচের খাত চালু',
        'expense_category.deactivate' => 'খরচের খাত বন্ধ',
        'config.update' => 'সেটিংস পরিবর্তন',
        'config.logo_update' => 'লোগো আপলোড',
        'config.logo_delete' => 'লোগো মোছা',
    ];

    /** মডিউল-কী => [নাম, palette] */
    public const MODULES = [
        'auth' => ['লগইন', 'system'],
        'capital' => ['দৈনিক হিসাব', 'finance'],
        'debit_credit' => ['জমা-উত্তোলন', 'finance'],
        'day' => ['দিন ক্লোজ', 'finance'],
        'account' => ['অ্যাকাউন্ট', 'student'],
        'account_form' => ['অ্যাকাউন্ট ফর্ম', 'student'],
        'service_request' => ['সেবা আবেদন', 'teacher'],
        'remittance' => ['রেমিট্যান্স', 'teacher'],
        'dps' => ['ডিপিএস', 'warn'],
        'staff' => ['কর্মী ও বেতন', 'staff'],
        'attendance' => ['কর্মী ও বেতন', 'staff'],
        'payroll' => ['কর্মী ও বেতন', 'staff'],
        'employee' => ['অ্যাডমিন ইউজার', 'academic'],
        'config' => ['সেটিংস', 'system'],
        'offer_letter' => ['অফার লেটার', 'result'],
        'expense' => ['দৈনিক খরচ', 'result'],
        'expense_category' => ['দৈনিক খরচ', 'result'],
    ];

    /** ফিল্টারে দেখানো মডিউল (একই নামের একাধিক কী একসাথে) */
    public const MODULE_FILTER = [
        'auth' => ['লগইন', ['auth']],
        'cash' => ['দৈনিক হিসাব ও লেনদেন', ['capital', 'debit_credit']],
        'day' => ['দিন ক্লোজ', ['day']],
        'account' => ['অ্যাকাউন্ট ও ফর্ম', ['account', 'account_form']],
        'dps' => ['ডিপিএস', ['dps', 'offer_letter']],
        'hr' => ['কর্মী ও বেতন', ['staff', 'attendance', 'payroll']],
        'admin' => ['অ্যাডমিন ইউজার', ['employee']],
        'expense' => ['দৈনিক খরচ', ['expense', 'expense_category']],
        'service-desk' => ['সেবা আবেদন ও রেমিট্যান্স', ['service_request', 'remittance']],
        'config' => ['সেটিংস', ['config']],
    ];

    /** মোছা বা আবার খোলা — কারণসহ দেখার মতো সংবেদনশীল কাজ */
    public const DANGER = [
        'debit_credit.delete', 'account.delete', 'dps.delete', 'staff.delete', 'attendance.delete',
        'payroll.delete', 'expense.delete', 'employee.delete', 'day.reopen', 'dps.reopen', 'payroll.reopen',
        'auth.login_failed', 'auth.login_blocked', 'employee.deactivate', 'employee.password_reset',
    ];

    public static function action(string $action): string
    {
        return self::ACTIONS[$action] ?? $action;
    }

    public static function module(string $action): array
    {
        $key = explode('.', $action)[0];

        return self::MODULES[$key] ?? [$key, 'system'];
    }

    public static function isDanger(string $action): bool
    {
        return in_array($action, self::DANGER, true);
    }

    /** কাজের ধরন চিপ => [নাম] */
    public const KINDS = [
        'create' => 'তৈরি',
        'update' => 'পরিবর্তন',
        'danger' => 'মোছা / রিওপেন',
        'login' => 'লগইন',
        'failed' => 'ব্যর্থ লগইন',
    ];

    /** @return array<int,string> এই ধরনের সব অ্যাকশন কী */
    public static function kindActions(string $kind): array
    {
        $all = array_keys(self::ACTIONS);

        return match ($kind) {
            'create' => array_values(array_filter($all, fn ($a) => preg_match('/\.(create|register_first_admin|logo_update)$/', $a))),
            'update' => array_values(array_filter($all, fn ($a) => preg_match('/\.(update|status|close|profile_update|password_change|activate|device_reset)$/', $a))),
            'danger' => array_values(array_filter($all, fn ($a) => preg_match('/\.(delete|reopen|deactivate|password_reset|logo_delete)$/', $a))),
            'login' => ['auth.login', 'auth.logout'],
            'failed' => ['auth.login_failed', 'auth.login_blocked'],
            default => [],
        };
    }
}
