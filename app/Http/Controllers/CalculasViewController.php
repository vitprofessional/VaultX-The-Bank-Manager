<?php

namespace App\Http\Controllers;

use App\Models\BankEmployee;
use App\Support\AuditLogger;
use App\Support\CurrentEmployee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class CalculasViewController extends Controller
{
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const LOCK_SECONDS = 300;

    public function index()
    {
        // আগে থেকেই লগইন করা থাকলে সরাসরি হোমে
        if (CurrentEmployee::get()) {
            return redirect()->route('home');
        }

        // লগইন পেজ শুধু জানতে চায় কোনো ইউজার আছে কি না
        $check = BankEmployee::query()->select('id')->limit(1)->get();

        return view('adminPanel.login', ['allemployee' => $check]);
    }

    /**
     * প্রথম সুপার অ্যাডমিন তৈরি — শুধু তখনই কাজ করবে যখন ডাটাবেসে কোনো ইউজার নেই।
     */
    public function registerCalculas(Request $requ)
    {
        if (BankEmployee::query()->exists()) {
            abort(403, 'Registration is closed.');
        }

        $requ->validate([
            'employeeName' => ['required', 'string', 'max:255'],
            'employeeMail' => ['nullable', 'email', 'max:255'],
            'loginId' => ['required', 'string', 'max:60'],
            'loginPass' => ['required', 'string', 'min:6', 'max:64'],
        ]);

        $data = new BankEmployee();
        $data->name = $requ->employeeName;
        $data->email = $requ->employeeMail;
        $data->employeeId = $requ->loginId;
        $data->password = Hash::make($requ->loginPass);
        $data->profileType = CurrentEmployee::SUPER_ADMIN;

        if ($data->save()) {
            AuditLogger::log('employee.register_first_admin', $data, null, $data->toArray());
            return back()->with('success', 'Success! Employee details saved successfully');
        }

        return back()->with('error', 'Sorry! Employee details failed to save');
    }

    public function loginCalculas(Request $requ)
    {
        $requ->validate([
            'loginId' => ['required', 'string', 'max:60'],
            'loginPass' => ['required', 'string', 'max:64'],
        ]);

        $throttleKey = 'admin-login:' . Str::lower((string) $requ->loginId) . '|' . $requ->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($throttleKey) / 60);
            return back()->with('error', "অনেকবার ভুল পাসওয়ার্ড দেওয়া হয়েছে। {$minutes} মিনিট পরে আবার চেষ্টা করুন।");
        }

        $data = BankEmployee::where(['employeeId' => $requ->loginId])->first();

        if (!$data || !Hash::check($requ->loginPass, (string) $data->password)) {
            RateLimiter::hit($throttleKey, self::LOCK_SECONDS);
            AuditLogger::log('auth.login_failed', null, null, ['loginId' => (string) $requ->loginId]);

            return back()
                ->withInput($requ->only('loginId'))
                ->with('error', $data ? 'Sorry! Wrong password provided' : 'Sorry! Employee details not found');
        }

        if (!$data->isActive()) {
            AuditLogger::log('auth.login_blocked', $data, null, null, 'নিষ্ক্রিয় ইউজার লগইনের চেষ্টা করেছেন');

            return back()
                ->withInput($requ->only('loginId'))
                ->with('error', 'এই ইউজার নিষ্ক্রিয়। সুপার অ্যাডমিনের সাথে যোগাযোগ করুন।');
        }

        RateLimiter::clear($throttleKey);

        // সেশন ফিক্সেশন ঠেকাতে নতুন সেশন আইডি
        $requ->session()->regenerate();
        try {
            $data->forceFill(['last_login_at' => now(), 'last_login_ip' => $requ->ip()])->saveQuietly();
        } catch (\Throwable $e) {
            // migrate চালানোর আগে এই কলাম না থাকলেও লগইন যেন চলে
        }
        CurrentEmployee::login($data);
        AuditLogger::log('auth.login', $data);

        return redirect(route('home'));
    }

    public function logoutCalculas()
    {
        if (CurrentEmployee::get()) {
            AuditLogger::log('auth.logout', CurrentEmployee::get());
        }

        session()->flush();
        session()->regenerate();
        CurrentEmployee::forget();

        return redirect(route('calculasLogin'))->with('error', 'Logout successful');
    }
}
