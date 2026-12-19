<?php

namespace App\Http\Controllers;

use App\Models\StaffAttendance;
use App\Models\StaffEmployee;
use App\Support\OfficeHours;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class StaffEmployeePanelController extends Controller
{
    private const DEVICE_COOKIE = 'bm_device';

    private function validToken(?string $t): ?string
    {
        return is_string($t) && preg_match('/^dv_[a-f0-9]{32}$/', $t) ? $t : null;
    }

    public function loginView(Request $request)
    {
        return view('staffPanel.login', ['deviceCookie' => $this->validToken($request->cookie(self::DEVICE_COOKIE))]);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'employee_code' => ['required', 'string', 'max:60'],
            'password' => ['required', 'string', 'max:64'],
            'device_fingerprint' => ['nullable', 'string', 'max:191'], // আগের পদ্ধতির হ্যাশ — শুধু পুরনো যুক্ততা নতুনে তোলার জন্য
            'device_token' => ['nullable', 'string', 'max:64'],
        ]);

        if (!$this->isDesktopRequest($request->userAgent() ?? '')) {
            return back()->with('error', 'স্টাফ লগইন শুধু ডেস্কটপ বা ল্যাপটপ থেকে করা যায়।')->withInput();
        }

        $throttleKey = 'staff-login:' . Str::lower($validated['employee_code']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $minutes = (int) ceil(RateLimiter::availableIn($throttleKey) / 60);
            return back()->with('error', "অনেকবার ভুল হয়েছে। {$minutes} মিনিট পরে আবার চেষ্টা করুন।")->withInput();
        }

        $staff = StaffEmployee::where('employee_code', $validated['employee_code'])->first();

        if (!$staff || !$staff->can_login || $staff->status !== 'active' || empty($staff->login_password)) {
            RateLimiter::hit($throttleKey, 300);
            return back()->with('error', 'এই কোডে লগইনের অনুমতি নেই। অ্যাডমিনের সাথে কথা বলুন।');
        }

        if (!Hash::check($validated['password'], (string) $staff->login_password)) {
            RateLimiter::hit($throttleKey, 300);
            return back()->with('error', 'কর্মী কোড বা পাসওয়ার্ড ঠিক নয়।');
        }

        RateLimiter::clear($throttleKey);

        // কম্পিউটার চেনা: ব্রাউজারে সংরক্ষিত র‍্যান্ডম টোকেন (localStorage) + দীর্ঘমেয়াদি কুকি।
        // আগের মতো ব্রাউজার আপডেট/জুম/রেজোলিউশনের উপর নির্ভর করে না, তাই বারবার "রিসেট" হয় না।
        $candidates = array_values(array_unique(array_filter([
            $this->validToken($validated['device_token'] ?? null),
            $this->validToken($request->cookie(self::DEVICE_COOKIE)),
        ])));
        $legacy = (string) ($validated['device_fingerprint'] ?? '');
        $bound = (string) $staff->device_fingerprint;

        if ($bound === '') {
            if (!$candidates) {
                return back()->with('error', 'কম্পিউটার চেনা যায়নি। ব্রাউজারের কুকি/স্টোরেজ চালু রেখে পেজ রিফ্রেশ করে আবার চেষ্টা করুন।')->withInput();
            }
            $token = $candidates[0];
            if (StaffEmployee::where('device_fingerprint', $token)->where('id', '!=', $staff->id)->exists()) {
                return back()->with('error', 'এই কম্পিউটার আগেই অন্য একজনের সাথে যুক্ত। একটি কম্পিউটার একজনই ব্যবহার করতে পারেন।');
            }
            $staff->device_fingerprint = $token;
            $staff->device_bound_at = now();
            $staff->save();
        } elseif (str_starts_with($bound, 'dv_')) {
            if (!in_array($bound, $candidates, true)) {
                return back()->with('error', 'এই অ্যাকাউন্ট অন্য কম্পিউটারের সাথে যুক্ত। কম্পিউটার বদলাতে অ্যাডমিনকে বলুন।');
            }
        } else {
            // পুরনো পদ্ধতির যুক্ততা: মিললে সাইলেন্টলি নতুন টোকেনে তুলে দেওয়া হয়, না মিললে অ্যাডমিন একবার রিসেট দেবেন
            if ($legacy === '' || !hash_equals($bound, $legacy) || !$candidates) {
                return back()->with('error', 'এই অ্যাকাউন্ট অন্য কম্পিউটারের সাথে যুক্ত। কম্পিউটার বদলাতে অ্যাডমিনকে বলুন।');
            }
            $token = $candidates[0];
            if (StaffEmployee::where('device_fingerprint', $token)->where('id', '!=', $staff->id)->exists()) {
                return back()->with('error', 'এই কম্পিউটার আগেই অন্য একজনের সাথে যুক্ত। একটি কম্পিউটার একজনই ব্যবহার করতে পারেন।');
            }
            $staff->device_fingerprint = $token;
            $staff->save();
        }

        // কুকি সবসময় যুক্ত টোকেনের সাথে মিলিয়ে রাখা (পাঁচ বছর)
        Cookie::queue(Cookie::make(self::DEVICE_COOKIE, (string) $staff->device_fingerprint, 60 * 24 * 365 * 5, '/', null, null, true, false, 'lax'));

        $request->session()->regenerate();
        session()->put('staffEmployee', $staff->id);

        return redirect()->route('staffDashboard');
    }

    public function logout()
    {
        session()->forget('staffEmployee');

        return redirect()->route('staffLogin')->with('success', 'লগআউট হয়েছে।');
    }

    public function dashboard()
    {
        $staff = $this->currentStaff();
        if (!$staff) {
            return redirect()->route('staffLogin')->with('error', 'সেশন শেষ হয়ে গেছে। আবার লগইন করুন।');
        }

        $now = Carbon::now();
        $monthStart = $now->copy()->startOfMonth()->toDateString();
        $monthRecords = StaffAttendance::where('staff_employee_id', $staff->id)
            ->whereBetween('attendance_date', [$monthStart, $now->copy()->endOfMonth()->toDateString()])
            ->get();

        return view('staffPanel.dashboard', [
            'staff' => $staff,
            'now' => $now,
            'hours' => OfficeHours::get(),
            'isOff' => OfficeHours::isOffDay($now),
            'todayAttendance' => $monthRecords->first(fn ($r) => Carbon::parse($r->attendance_date)->isSameDay($now)),
            'month' => [
                'present' => $monthRecords->where('status', 'present')->count(),
                'late' => $monthRecords->where('status', 'late')->count(),
                'absent' => $monthRecords->where('status', 'absent')->count(),
                'leave' => $monthRecords->where('status', 'leave')->count(),
            ],
            'recentAttendance' => StaffAttendance::where('staff_employee_id', $staff->id)
                ->orderByDesc('attendance_date')->limit(8)->get(),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $staff = $this->currentStaff();
        if (!$staff) {
            return redirect()->route('staffLogin')->with('error', 'সেশন শেষ হয়ে গেছে। আবার লগইন করুন।');
        }

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'mobile' => ['nullable', 'string', 'max:30'],
        ]);

        $staff->full_name = $validated['full_name'];
        $staff->email = $validated['email'] ?? null;
        $staff->mobile = $validated['mobile'] ?? null;
        $staff->save();

        return back()->with('success', 'প্রোফাইল সংরক্ষণ হয়েছে।');
    }

    /** আসার হাজিরা — সময় সার্ভার থেকে নেওয়া হয়, কর্মী নিজে লিখতে পারেন না। */
    public function checkIn(Request $request)
    {
        $staff = $this->guard();
        if ($staff instanceof \Illuminate\Http\RedirectResponse) {
            return $staff;
        }

        $now = Carbon::now();
        $existing = $this->todayRecord($staff, $now);
        if ($existing) {
            return back()->with('error', $existing->marked_by === null && $existing->check_in_time
                ? 'আজকের আসার হাজিরা আগেই দেওয়া হয়েছে।'
                : 'আজকের হাজিরা অ্যাডমিন আগেই দিয়ে দিয়েছেন। বদলাতে চাইলে অ্যাডমিনকে বলুন।');
        }

        $time = $now->format('H:i:s');
        $late = OfficeHours::isLate($time);

        StaffAttendance::create([
            'staff_employee_id' => $staff->id,
            'attendance_date' => $now->toDateString(),
            'status' => $late ? 'late' : 'present',
            'check_in_time' => $time,
            'note' => $request->filled('note') ? Str::limit(trim($request->input('note')), 250, '') : null,
            'marked_by' => null,
        ]);

        return back()->with('success', 'আসার হাজিরা হয়েছে — ' . OfficeHours::bnTime($now) . ($late ? ' (দেরি)' : '') . '।');
    }

    public function checkOut(Request $request)
    {
        $staff = $this->guard();
        if ($staff instanceof \Illuminate\Http\RedirectResponse) {
            return $staff;
        }

        $now = Carbon::now();
        $rec = $this->todayRecord($staff, $now);

        if (!$rec || !$rec->check_in_time || !in_array($rec->status, ['present', 'late'], true)) {
            return back()->with('error', 'আগে আসার হাজিরা দিন, তারপর যাওয়ার সময় দেওয়া যাবে।');
        }
        if ($rec->check_out_time) {
            return back()->with('error', 'আজকের যাওয়ার সময় আগেই দেওয়া হয়েছে।');
        }

        $rec->update(['check_out_time' => $now->format('H:i:s')]);

        return back()->with('success', 'যাওয়ার সময় সংরক্ষণ হয়েছে — ' . OfficeHours::bnTime($now) . '।');
    }

    public function leaveToday(Request $request)
    {
        $staff = $this->guard();
        if ($staff instanceof \Illuminate\Http\RedirectResponse) {
            return $staff;
        }

        $now = Carbon::now();
        if ($this->todayRecord($staff, $now)) {
            return back()->with('error', 'আজকের হাজিরা আগেই দেওয়া হয়েছে।');
        }

        $request->validate(['note' => ['required', 'string', 'max:250']], ['note.required' => 'ছুটির কারণ লিখুন।']);

        StaffAttendance::create([
            'staff_employee_id' => $staff->id,
            'attendance_date' => $now->toDateString(),
            'status' => 'leave',
            'note' => trim($request->input('note')),
            'marked_by' => null,
        ]);

        return back()->with('success', 'আজকের ছুটি জানানো হয়েছে। অ্যাডমিন দেখে নেবেন।');
    }

    private function guard()
    {
        $staff = $this->currentStaff();
        if (!$staff) {
            return redirect()->route('staffLogin')->with('error', 'সেশন শেষ হয়ে গেছে। আবার লগইন করুন।');
        }
        if (!$staff->attendance_access) {
            return back()->with('error', 'আপনার অ্যাকাউন্টে নিজে হাজিরা দেওয়ার অনুমতি নেই।');
        }

        return $staff;
    }

    private function todayRecord(StaffEmployee $staff, Carbon $now): ?StaffAttendance
    {
        return StaffAttendance::where('staff_employee_id', $staff->id)->whereDate('attendance_date', $now->toDateString())->first();
    }

    private function currentStaff(): ?StaffEmployee
    {
        $staffId = session('staffEmployee');
        if (empty($staffId)) {
            return null;
        }

        return StaffEmployee::find($staffId);
    }

    private function isDesktopRequest(string $userAgent): bool
    {
        return !preg_match('/android|iphone|ipad|ipod|iemobile|opera mini|mobile/i', $userAgent);
    }
}
