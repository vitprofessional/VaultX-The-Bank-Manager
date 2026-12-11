<?php

namespace App\Http\Controllers;

use App\Models\BankEmployee;
use App\Support\AuditLogger;
use App\Support\CurrentEmployee;
use App\Support\ModuleRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/** অ্যাডমিন ইউজার: তালিকা, তৈরি/পরিবর্তন, নিষ্ক্রিয় করা, পাসওয়ার্ড রিসেট। */
class AdminUserController extends Controller
{
    public const ROLES = [
        CurrentEmployee::SUPER_ADMIN => ['Super Admin', 'সব কিছু — সেটিংস, অডিট লগ ও ইউজার সহ'],
        CurrentEmployee::GENERAL_ADMIN => ['General Admin', 'সেটিংস, কর্মী-বেতন ও ইউজার, অডিট লগ ছাড়া'],
        CurrentEmployee::MANAGER => ['Manager', 'হিসাব, অ্যাকাউন্ট, দিন ক্লোজ ও কর্মী-বেতন'],
        CurrentEmployee::CASHIER => ['Cashier', 'শুধু দৈনিক লেনদেন, অ্যাকাউন্ট ও ডিপিএস'],
    ];

    public function index()
    {
        $me = CurrentEmployee::get();
        if (!$me) {
            return redirect()->route('calculasLogin');
        }

        $users = BankEmployee::query()
            ->when(!CurrentEmployee::isSuperAdmin(), fn ($q) => $q->where('creator', $me->id))
            ->orderByDesc('id')
            ->get();

        $creators = BankEmployee::whereIn('id', $users->pluck('creator')->filter()->unique())->pluck('name', 'id');

        return view('adminPanel.users.index', [
            'users' => $users,
            'creators' => $creators,
            'me' => $me,
            'matrix' => ModuleRegistry::accessMatrix(),
            'canCreate' => CurrentEmployee::assignableRoles() !== [],
        ]);
    }

    public function create()
    {
        return view('adminPanel.users.form', ['profile' => null, 'roles' => $this->allowedRoles()]);
    }

    public function edit($id)
    {
        $user = BankEmployee::find($id);
        if (!$user || !CurrentEmployee::canManageEmployee($user)) {
            return redirect()->route('bankEmployee')->with('error', 'এই ইউজার এডিট করার অনুমতি আপনার নেই।');
        }

        return view('adminPanel.users.form', [
            'profile' => $user,
            'roles' => $this->allowedRoles(),
            'creatorName' => $user->creator ? BankEmployee::where('id', $user->creator)->value('name') : null,
            'lastSuper' => $this->isLastActiveSuper($user),
        ]);
    }

    public function save(Request $request)
    {
        $allowed = CurrentEmployee::assignableRoles();
        $isUpdate = $request->filled('profileId');

        $rules = [
            'profileId' => ['nullable', 'integer'],
            'employeeName' => ['required', 'string', 'max:255'],
            'employeeMail' => ['nullable', 'email', 'max:255'],
            'employeeMobile' => ['nullable', 'string', 'max:30'],
            'profileType' => ['required', 'integer', Rule::in($allowed)],
            'is_active' => ['nullable', 'in:0,1'],
        ];
        if ($isUpdate) {
            $rules['loginPass'] = ['nullable', 'string', 'min:8', 'max:64'];
        } else {
            $rules['loginId'] = ['required', 'string', 'max:60', 'regex:/^[A-Za-z0-9_.\-]+$/'];
            $rules['loginPass'] = ['required', 'string', 'min:8', 'max:64'];
        }

        $request->validate($rules, [
            'profileType.in' => 'এই ভূমিকা দেওয়ার অনুমতি আপনার নেই।',
            'loginId.regex' => 'লগইন আইডিতে শুধু ইংরেজি অক্ষর, সংখ্যা ও _ . - চলবে।',
            'loginPass.min' => 'পাসওয়ার্ড কমপক্ষে ৮ অক্ষরের হতে হবে।',
            'loginPass.required' => 'নতুন ইউজারের পাসওয়ার্ড দিন।',
        ]);

        if ($isUpdate) {
            $user = BankEmployee::find($request->profileId);
            if (!$user) {
                return back()->with('error', 'ইউজার পাওয়া যায়নি।');
            }
            if (!CurrentEmployee::canManageEmployee($user)) {
                return back()->with('error', 'এই ইউজার এডিট করার অনুমতি আপনার নেই।');
            }
            $makeInactive = $request->input('is_active', '1') === '0';
            if ($this->isLastActiveSuper($user)
                && ((int) $request->profileType !== CurrentEmployee::SUPER_ADMIN || $makeInactive)) {
                return back()->withInput()->with('error', 'শেষ সক্রিয় সুপার অ্যাডমিনের ভূমিকা বদলানো বা তাঁকে নিষ্ক্রিয় করা যাবে না।');
            }
        } else {
            if (BankEmployee::where('employeeId', $request->loginId)->exists()) {
                return back()->withInput()->with('error', 'এই লগইন আইডি আগেই নেওয়া হয়েছে।');
            }
            $user = new BankEmployee();
            $user->creator = CurrentEmployee::id();
            $user->employeeId = $request->loginId;
        }

        $old = $isUpdate ? $user->toArray() : null;
        $wasActive = $isUpdate ? $user->isActive() : true;

        $user->name = $request->employeeName;
        $user->email = (string) $request->employeeMail;
        $user->mobile = $request->employeeMobile;
        $user->profileType = (int) $request->profileType;
        $user->is_active = $request->input('is_active', '1') === '1';

        $bump = false;
        if ($request->filled('loginPass')) {
            $user->password = Hash::make($request->loginPass);
            $bump = true;
        }
        if ($isUpdate && $wasActive && !$user->is_active) {
            $bump = true;
        }
        if ($isUpdate && (int) $old['profileType'] !== (int) $user->profileType) {
            $bump = true;
        }
        if ($bump) {
            $user->session_version = (int) ($user->session_version ?? 0) + 1;
        }

        $user->save();
        AuditLogger::log($isUpdate ? 'employee.update' : 'employee.create', $user, $old, $user->toArray());

        return redirect()->route('bankEmployee')->with('success', $isUpdate ? 'ইউজারের তথ্য সংরক্ষণ করা হয়েছে।' : 'নতুন ইউজার তৈরি হয়েছে।');
    }

    public function toggle($id)
    {
        $user = BankEmployee::find($id);
        if (!$user || !CurrentEmployee::canManageEmployee($user)) {
            return back()->with('error', 'এই ইউজার পরিবর্তনের অনুমতি আপনার নেই।');
        }

        if ($user->isActive()) {
            if ($this->isLastActiveSuper($user)) {
                return back()->with('error', 'শেষ সক্রিয় সুপার অ্যাডমিনকে নিষ্ক্রিয় করা যাবে না।');
            }
            $user->is_active = false;
            $user->session_version = (int) ($user->session_version ?? 0) + 1;
            $user->save();
            AuditLogger::log('employee.deactivate', $user, null, null, $user->name . ' নিষ্ক্রিয় করা হয়েছে');

            return back()->with('success', $user->name . ' এখন নিষ্ক্রিয় — লগইন করতে পারবেন না।');
        }

        $user->is_active = true;
        $user->save();
        AuditLogger::log('employee.activate', $user, null, null, $user->name . ' আবার সক্রিয় করা হয়েছে');

        return back()->with('success', $user->name . ' আবার সক্রিয় হয়েছে।');
    }

    public function resetPassword($id)
    {
        $user = BankEmployee::find($id);
        if (!$user || !CurrentEmployee::canManageEmployee($user)) {
            return back()->with('error', 'এই ইউজারের পাসওয়ার্ড বদলানোর অনুমতি আপনার নেই।');
        }

        $password = self::generatePassword();
        $user->password = Hash::make($password);
        $user->session_version = (int) ($user->session_version ?? 0) + 1;
        $user->save();
        AuditLogger::log('employee.password_reset', $user, null, null, $user->name . '-এর পাসওয়ার্ড রিসেট করা হয়েছে');

        return back()->with('new_password', ['name' => $user->name, 'login' => $user->employeeId, 'password' => $password]);
    }

    public static function generatePassword(int $length = 10): string
    {
        $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= $chars[random_int(0, strlen($chars) - 1)];
        }

        return $out;
    }

    private function allowedRoles(): array
    {
        return array_intersect_key(self::ROLES, array_flip(CurrentEmployee::assignableRoles()));
    }

    private function isLastActiveSuper(BankEmployee $user): bool
    {
        return (int) $user->profileType === CurrentEmployee::SUPER_ADMIN
            && $user->isActive()
            && BankEmployee::where('profileType', CurrentEmployee::SUPER_ADMIN)
                ->where(fn ($q) => $q->where('is_active', true)->orWhereNull('is_active'))
                ->count() <= 1;
    }
}
