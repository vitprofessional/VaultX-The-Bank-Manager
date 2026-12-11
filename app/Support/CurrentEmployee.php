<?php

namespace App\Support;

use App\Models\BankEmployee;
use Illuminate\Support\Facades\Session;

/**
 * এক জায়গা থেকে লগইন করা কর্মীর তথ্য ও রোল বের করার হেল্পার।
 *
 * রোল (profileType): 1 = Super Admin, 2 = General Admin, 3 = Manager, 4 = Cashier
 */
class CurrentEmployee
{
    public const SUPER_ADMIN = 1;
    public const GENERAL_ADMIN = 2;
    public const MANAGER = 3;
    public const CASHIER = 4;

    public const SESSION_KEYS = [
        self::SUPER_ADMIN => 'superAdmin',
        self::GENERAL_ADMIN => 'generalAdmin',
        self::MANAGER => 'manager',
        self::CASHIER => 'cashier',
    ];

    private static ?BankEmployee $cached = null;
    private static ?string $cacheSignature = null;

    public static function get(): ?BankEmployee
    {
        // সেশনের কোন কী-তে কোন আইডি আছে তার ভিত্তিতে ক্যাশ (একই রিকোয়েস্টে বারবার কোয়েরি এড়াতে)
        $key = null;
        foreach (self::SESSION_KEYS as $sessionKey) {
            if (Session::has($sessionKey)) {
                $key = $sessionKey;
                break;
            }
        }
        $signature = $key ? $key . ':' . Session::get($key) : 'guest';

        if (self::$cacheSignature === $signature) {
            return self::$cached;
        }

        self::$cached = $key ? BankEmployee::find(Session::get($key)) : null;
        self::$cacheSignature = $signature;

        return self::$cached;
    }

    public static function id(): ?int
    {
        return self::get()?->id;
    }

    public static function role(): ?int
    {
        $employee = self::get();

        return $employee ? (int) $employee->profileType : null;
    }

    public static function isSuperAdmin(): bool
    {
        return self::role() === self::SUPER_ADMIN;
    }

    public static function isCashier(): bool
    {
        return self::role() === self::CASHIER;
    }

    /**
     * লগইনের সময় সেশনে সঠিক রোল-কী বসানো।
     */
    public static function login(BankEmployee $employee): void
    {
        self::clearSessionKeys();
        $role = (int) $employee->profileType;
        $key = self::SESSION_KEYS[$role] ?? 'cashier';
        Session::put($key, $employee->id);
        Session::put('session_version', (int) ($employee->session_version ?? 0));
        Session::put('login_at', now()->toDateTimeString());
        self::forget();
    }

    /** নিষ্ক্রিয় ইউজার বা পাসওয়ার্ড বদলের পর পুরোনো সেশন অচল করা। */
    public static function sessionValid(BankEmployee $employee): bool
    {
        return $employee->isActive()
            && (int) Session::get('session_version', 0) === (int) ($employee->session_version ?? 0);
    }

    public static function clearSessionKeys(): void
    {
        foreach (self::SESSION_KEYS as $key) {
            Session::forget($key);
        }
    }

    /**
     * ডাটাবেসে রোল বদলে গেলে সেশনের রোল-কী মিলিয়ে নেওয়া।
     * কর্মী মুছে গেলে false রিটার্ন করে।
     */
    public static function syncSession(): bool
    {
        $employee = self::get();
        if (!$employee) {
            self::clearSessionKeys();
            return false;
        }

        if (!self::sessionValid($employee)) {
            self::clearSessionKeys();
            self::forget();
            return false;
        }

        $expectedKey = self::SESSION_KEYS[(int) $employee->profileType] ?? 'cashier';
        if (!Session::has($expectedKey) || (int) Session::get($expectedKey) !== (int) $employee->id) {
            self::clearSessionKeys();
            Session::put($expectedKey, $employee->id);
        }

        return true;
    }

    /**
     * এই রোল কোন কোন রোলের ইউজার বানাতে/এডিট করতে পারবে।
     */
    public static function assignableRoles(): array
    {
        return match (self::role()) {
            self::SUPER_ADMIN => [self::SUPER_ADMIN, self::GENERAL_ADMIN, self::MANAGER, self::CASHIER],
            self::GENERAL_ADMIN => [self::MANAGER, self::CASHIER],
            self::MANAGER => [self::CASHIER],
            default => [],
        };
    }

    /**
     * বর্তমান ইউজার কি এই অ্যাডমিন ইউজারকে এডিট/ডিলিট করতে পারবে?
     */
    public static function canManageEmployee(BankEmployee $target): bool
    {
        $me = self::get();
        if (!$me || (int) $me->id === (int) $target->id) {
            return false;
        }

        if (self::isSuperAdmin()) {
            return true;
        }

        return in_array((int) $target->profileType, self::assignableRoles(), true)
            && (int) $target->creator === (int) $me->id;
    }

    /**
     * ক্যাশ এন্ট্রির (ব্যালেন্স, ডেবিট/ক্রেডিট) জন্য কোন ক্যাশিয়ারের নামে কাজ হবে।
     * সুপার অ্যাডমিন যেকোনো ক্যাশিয়ার বেছে নিতে পারেন; ক্যাশিয়ার শুধু নিজের।
     * অন্য রোল হলে null।
     */
    public static function resolveCashierId($requestedId): ?int
    {
        if (self::isCashier()) {
            return self::id();
        }

        if (self::isSuperAdmin() && !empty($requestedId)) {
            $isCashier = BankEmployee::where('id', (int) $requestedId)
                ->where('profileType', self::CASHIER)
                ->exists();

            return $isCashier ? (int) $requestedId : null;
        }

        return null;
    }

    /**
     * এই ক্যাশিয়ারের রেকর্ড বর্তমান ইউজার বদলাতে পারবে কি না।
     */
    public static function canTouchCashierRecord($ownerId): bool
    {
        if (self::isSuperAdmin()) {
            return true;
        }

        return self::isCashier() && (int) $ownerId === (int) self::id();
    }

    public static function forget(): void
    {
        self::$cached = null;
        self::$cacheSignature = null;
    }
}
