<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/**
 * ড্যাশবোর্ডের মডিউল, মেনু টাইল, সার্চ ও ব্রেডক্রাম্বের এক জায়গার তালিকা।
 *
 * roles: কোন রোল দেখতে পাবে (CurrentEmployee-এর রোল নম্বর)। খালি = সবাই।
 * palette: bm-modern.css-এর .bm-c-<palette> রঙ।
 */
class ModuleRegistry
{
    private const ALL = [1, 2, 3, 4];
    private const CASH = [1, 4];
    private const ADMINS = [1, 2, 3];
    private const SUPER = [1];

    public static function definitions(): array
    {
        return [
            [
                'slug' => 'cash', 'label' => 'লেনদেন ও হিসাব', 'icon' => 'fa-wallet', 'palette' => 'finance',
                'description' => 'দৈনিক ওপেনিং ব্যালেন্স, জমা ও উত্তোলন এন্ট্রি এবং আজকের লেনদেনের তালিকা।',
                'items' => [
                    ['label' => 'দৈনিক ওপেনিং হিসাব', 'hint' => 'Opening Balance', 'route' => 'cashBook', 'icon' => 'fa-calculator', 'palette' => 'finance', 'roles' => self::CASH, 'active' => ['cashBook', 'editCalculas']],
                    ['label' => 'জমা ও উত্তোলন', 'hint' => 'Debit / Credit', 'route' => 'debitCredit', 'icon' => 'fa-right-left', 'palette' => 'student', 'roles' => self::CASH, 'active' => ['debitCredit', 'editDCdata']],
                ],
            ],
            [
                'slug' => 'expense', 'label' => 'দৈনিক খরচ', 'icon' => 'fa-receipt', 'palette' => 'result',
                'description' => 'আউটলেটের দৈনন্দিন খরচের আলাদা খাতা — খাত, প্রাপক, ভাউচার ও রসিদসহ।',
                'items' => [
                    ['label' => 'খরচের তালিকা', 'hint' => 'Expenses', 'route' => 'expenseList', 'icon' => 'fa-receipt', 'palette' => 'result', 'roles' => self::ADMINS, 'active' => ['expenseList', 'expenseCreate', 'expenseEdit']],
                    ['label' => 'মাসিক খরচ রিপোর্ট', 'hint' => 'Expense Report', 'route' => 'expenseReport', 'icon' => 'fa-chart-column', 'palette' => 'finance', 'roles' => self::ADMINS, 'active' => ['expenseReport']],
                    ['label' => 'খরচের খাত', 'hint' => 'Categories', 'route' => 'expenseCategories', 'icon' => 'fa-tags', 'palette' => 'teacher', 'roles' => self::ADMINS, 'active' => ['expenseCategories']],
                ],
            ],
            [
                'slug' => 'service-desk', 'label' => 'সেবা আবেদন ও রেমিট্যান্স', 'icon' => 'fa-paper-plane', 'palette' => 'teacher',
                'description' => 'গ্রাহকের সেবা আবেদন ফর্ম ও রেমিট্যান্স পেমেন্ট ফর্ম — ভরুন, প্রিন্ট করুন, রেজিস্টারে হিসাব রাখুন।',
                'items' => [
                    ['label' => 'সেবা আবেদন ও রেমিট্যান্স', 'hint' => 'Service Desk', 'route' => 'serviceDesk', 'icon' => 'fa-paper-plane', 'palette' => 'teacher', 'roles' => self::ALL, 'active' => ['serviceDesk', 'serviceRequestForm', 'serviceRequestPrint', 'remittanceForm', 'remittancePrint']],
                    ['label' => 'আবেদন ও রেমিট্যান্স রেজিস্টার', 'hint' => 'Register', 'route' => 'serviceDeskRegister', 'icon' => 'fa-clipboard-list', 'palette' => 'finance', 'roles' => self::ALL, 'active' => ['serviceDeskRegister']],
                ],
            ],
            [
                'slug' => 'reports', 'label' => 'রিপোর্ট ও দিন ক্লোজ', 'icon' => 'fa-chart-column', 'palette' => 'result',
                'description' => 'তারিখ ধরে দিনের হিসাবের রিপোর্ট, প্রিন্ট এবং দিন ক্লোজ / রিওপেন।',
                'items' => [
                    ['label' => 'রিপোর্ট ও দিন ক্লোজ', 'hint' => 'Report & Day Close', 'route' => 'generateReport', 'icon' => 'fa-file-invoice', 'palette' => 'result', 'roles' => self::ALL, 'active' => ['generateReport', 'getData']],
                ],
            ],
            [
                'slug' => 'accounts', 'label' => 'কাস্টমার অ্যাকাউন্ট', 'icon' => 'fa-users', 'palette' => 'student',
                'description' => 'নতুন কাস্টমার অ্যাকাউন্ট খোলা, তালিকা দেখা ও ফর্ম প্রিন্ট।',
                'items' => [
                    ['label' => 'নতুন অ্যাকাউন্ট', 'hint' => 'Create Account', 'route' => 'accountCreation', 'icon' => 'fa-user-plus', 'palette' => 'teacher', 'roles' => self::ALL, 'active' => ['accountCreation']],
                    ['label' => 'অ্যাকাউন্ট তালিকা', 'hint' => 'Account List', 'route' => 'acList', 'icon' => 'fa-address-book', 'palette' => 'student', 'roles' => self::ALL, 'active' => ['acList', 'acView', 'acEdit', 'accountForms', 'accountFormFill']],
                    ['label' => 'ফর্ম রেজিস্টার', 'hint' => 'Form Register', 'route' => 'accountFormRegister', 'icon' => 'fa-clipboard-list', 'palette' => 'finance', 'roles' => self::ALL, 'active' => ['accountFormRegister']],
                ],
            ],
            [
                'slug' => 'dps', 'label' => 'ডিপিএস', 'icon' => 'fa-piggy-bank', 'palette' => 'result',
                'description' => 'গ্রাহকের ডিপিএস খোলা, তালিকা, কার্ড প্রিন্ট, মেয়াদপূর্তিতে বন্ধ করা আর অফার লেটারের রেট।',
                'items' => [
                    ['label' => 'ডিপিএস তালিকা', 'hint' => 'DPS List', 'route' => 'dpsList', 'icon' => 'fa-list-check', 'palette' => 'result', 'roles' => self::ALL, 'active' => ['dpsList', 'dpsShow', 'dpsEdit']],
                    ['label' => 'নতুন ডিপিএস', 'hint' => 'Open DPS', 'route' => 'dpsCreate', 'icon' => 'fa-circle-plus', 'palette' => 'student', 'roles' => self::ALL, 'active' => ['dpsCreate']],
                    ['label' => 'মেয়াদপূর্তি ও বন্ধ', 'hint' => 'Maturity & Close', 'route' => 'dpsMaturity', 'icon' => 'fa-flag-checkered', 'palette' => 'teacher', 'roles' => self::ALL, 'active' => ['dpsMaturity']],
                    ['label' => 'অফার লেটার', 'hint' => 'Offer Letter', 'route' => 'offerLetter', 'icon' => 'fa-file-lines', 'palette' => 'academic', 'roles' => self::ALL, 'active' => ['offerLetter']],
                    ['label' => 'অফার লেটারের রেট', 'hint' => 'Offer Rates', 'route' => 'offerLetterRates', 'icon' => 'fa-percent', 'palette' => 'warn', 'roles' => self::ADMINS, 'active' => ['offerLetterRates']],
                ],
            ],
            [
                'slug' => 'staff', 'label' => 'কর্মী ও বেতন', 'icon' => 'fa-briefcase', 'palette' => 'staff',
                'description' => 'কর্মীর প্রোফাইল, হাজিরা, বেতন শিট, পে-স্লিপ ও আইডি কার্ড।',
                'items' => [
                    ['label' => 'কর্মী তালিকা', 'hint' => 'Employees', 'route' => 'hrEmployeeIndex', 'icon' => 'fa-user-group', 'palette' => 'staff', 'roles' => self::ADMINS, 'active' => ['hrEmployeeIndex', 'hrEmployeeCreate', 'hrEmployeeEdit', 'hrEmployeeIdCardPreview']],
                    ['label' => 'দৈনিক হাজিরা', 'hint' => 'Daily Attendance', 'route' => 'hrAttendanceDay', 'icon' => 'fa-calendar-check', 'palette' => 'attendance', 'roles' => self::ADMINS, 'active' => ['hrAttendanceDay']],
                    ['label' => 'মাসিক হাজিরা', 'hint' => 'Monthly Attendance', 'route' => 'hrAttendanceMonth', 'icon' => 'fa-table-cells', 'palette' => 'student', 'roles' => self::ADMINS, 'active' => ['hrAttendanceMonth']],
                    ['label' => 'মাসিক বেতন', 'hint' => 'Payroll', 'route' => 'hrPayroll', 'icon' => 'fa-sack-dollar', 'palette' => 'warn', 'roles' => self::ADMINS, 'active' => ['hrPayroll', 'hrPayrollSlip']],
                ],
            ],
            [
                'slug' => 'admin', 'label' => 'অ্যাডমিন ও নিরাপত্তা', 'icon' => 'fa-shield-halved', 'palette' => 'people',
                'description' => 'অ্যাডমিন ইউজার ও রোল ব্যবস্থাপনা এবং কে কী পরিবর্তন করেছে তার অডিট লগ।',
                'items' => [
                    ['label' => 'অ্যাডমিন ইউজার', 'hint' => 'Admin Users', 'route' => 'bankEmployee', 'icon' => 'fa-user-shield', 'palette' => 'academic', 'roles' => self::ADMINS, 'active' => ['bankEmployee', 'editEmployee', 'employeeList', 'employeeCreateForm']],
                    ['label' => 'অডিট লগ', 'hint' => 'Audit Log', 'route' => 'auditLog', 'icon' => 'fa-clock-rotate-left', 'palette' => 'people', 'roles' => self::SUPER, 'active' => ['auditLog']],
                ],
            ],
            [
                'slug' => 'settings', 'label' => 'সেটিংস ও প্রোফাইল', 'icon' => 'fa-gear', 'palette' => 'system',
                'description' => 'আউটলেটের তথ্য ও লোগো, নিজের প্রোফাইল এবং পাসওয়ার্ড।',
                'items' => [
                    ['label' => 'আউটলেট সেটিংস', 'hint' => 'Outlet Settings', 'route' => 'serverConfig', 'icon' => 'fa-sliders', 'palette' => 'system', 'roles' => self::ADMINS, 'active' => ['serverConfig']],
                    ['label' => 'আমার প্রোফাইল', 'hint' => 'My Profile', 'route' => 'userProfile', 'icon' => 'fa-id-badge', 'palette' => 'website', 'roles' => self::ALL, 'active' => ['userProfile']],
                    ['label' => 'পাসওয়ার্ড পরিবর্তন', 'hint' => 'Change Password', 'route' => 'changeUserPass', 'icon' => 'fa-key', 'palette' => 'result', 'roles' => self::ALL, 'active' => ['changeUserPass']],
                    ['label' => 'প্রজেক্ট ব্রোশিওর', 'hint' => 'Brochure', 'route' => 'projectBrochure', 'icon' => 'fa-book-open', 'palette' => 'attendance', 'roles' => self::ALL, 'active' => ['projectBrochure']],
                ],
            ],
        ];
    }

    /**
     * কোন রোল কোন মেনু ব্যবহার করতে পারে — অ্যাডমিন ইউজার পেজের ছকের জন্য।
     *
     * @return array<int, array{label:string, roles:array<int,int>}>
     */
    public static function accessMatrix(): array
    {
        $rows = [];
        foreach (self::definitions() as $module) {
            foreach ($module['items'] as $item) {
                if (in_array($item['route'], ['userProfile', 'changeUserPass', 'projectBrochure'], true)) {
                    continue;
                }
                $rows[] = ['label' => $item['label'], 'roles' => $item['roles'] ?? self::ALL];
            }
        }

        return $rows;
    }

    /**
     * বর্তমান ইউজারের রোল অনুযায়ী মডিউল (খালি মডিউল বাদ)।
     */
    public static function modules(): array
    {
        $role = CurrentEmployee::role();
        $modules = [];

        foreach (self::definitions() as $module) {
            $module['items'] = array_values(array_filter($module['items'], function ($item) use ($role) {
                return in_array($role, $item['roles'] ?? self::ALL, true) && Route::has($item['route']);
            }));

            if (!empty($module['items'])) {
                $modules[] = $module;
            }
        }

        return $modules;
    }

    public static function find(string $slug): ?array
    {
        foreach (self::modules() as $module) {
            if ($module['slug'] === $slug) {
                return $module;
            }
        }

        return null;
    }

    /**
     * ড্যাশবোর্ডের "দ্রুত যান" টাইল।
     */
    public static function quickAccess(): array
    {
        $wanted = ['cashBook', 'debitCredit', 'generateReport', 'accountCreation', 'acList', 'dpsList', 'hrEmployeeIndex', 'expenseList', 'serviceDesk', 'bankEmployee', 'auditLog'];
        $items = [];

        foreach (self::modules() as $module) {
            foreach ($module['items'] as $item) {
                $items[$item['route']] = $item + ['module' => $module['label']];
            }
        }

        return array_values(array_filter(array_map(fn ($route) => $items[$route] ?? null, $wanted)));
    }

    /**
     * বর্তমান রাউট কোন মডিউল ও মেনুর অংশ (ব্রেডক্রাম্বের জন্য)।
     */
    public static function locate(?string $routeName): ?array
    {
        if (!$routeName) {
            return null;
        }

        foreach (self::modules() as $module) {
            foreach ($module['items'] as $item) {
                if (in_array($routeName, $item['active'] ?? [$item['route']], true)) {
                    return ['module' => $module, 'item' => $item];
                }
            }
        }

        return null;
    }
}
