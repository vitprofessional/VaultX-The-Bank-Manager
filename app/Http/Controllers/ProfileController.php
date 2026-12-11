<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Support\AuditLogger;
use App\Support\CurrentEmployee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;

/** নিজের প্রোফাইল ও পাসওয়ার্ড। */
class ProfileController extends Controller
{
    public function show()
    {
        $me = CurrentEmployee::get();
        $recent = collect();
        $lastFailed = null;

        if ($me && Schema::hasTable('audit_logs')) {
            $recent = AuditLog::where('employee_id', $me->id)->orderByDesc('id')->limit(5)->get();
            $lastFailed = AuditLog::where('action', 'auth.login_failed')
                ->where('new_values', 'like', '%"loginId":' . json_encode((string) $me->employeeId) . '%')
                ->orderByDesc('id')->first();
        }

        return view('adminPanel.profile', [
            'me' => $me,
            'recent' => $recent,
            'lastFailed' => $lastFailed,
            'loginAt' => Session::get('login_at'),
        ]);
    }

    public function save(Request $request)
    {
        $request->validate([
            'employeeName' => ['required', 'string', 'max:255'],
            'employeeMail' => ['nullable', 'email', 'max:255'],
            'employeeMobile' => ['nullable', 'string', 'max:30'],
        ]);

        $me = CurrentEmployee::get();
        if (!$me) {
            return back()->with('error', 'প্রোফাইল পাওয়া যায়নি।');
        }

        $old = $me->toArray();
        $me->name = $request->employeeName;
        $me->email = (string) $request->employeeMail;
        $me->mobile = $request->employeeMobile;
        $me->save();
        AuditLogger::log('employee.profile_update', $me, $old, $me->toArray());

        return back()->with('success', 'প্রোফাইল সংরক্ষণ করা হয়েছে।');
    }

    public function passwordForm()
    {
        return view('adminPanel.updatePassword');
    }

    public function savePassword(Request $request)
    {
        $request->validate([
            'loginPass' => ['required', 'string'],
            'newPass' => ['required', 'string', 'min:8', 'max:64'],
            'confirmPass' => ['required', 'same:newPass'],
        ], [
            'newPass.min' => 'নতুন পাসওয়ার্ড কমপক্ষে ৮ অক্ষরের হতে হবে।',
            'confirmPass.same' => 'নতুন পাসওয়ার্ড আর আবার-লেখা পাসওয়ার্ড মিলছে না।',
        ]);

        $me = CurrentEmployee::get();
        if (!$me) {
            return back()->with('error', 'প্রোফাইল পাওয়া যায়নি।');
        }

        if (!Hash::check($request->loginPass, (string) $me->password)) {
            return back()->with('error', 'বর্তমান পাসওয়ার্ড ঠিক নয়।');
        }
        if (Hash::check($request->newPass, (string) $me->password)) {
            return back()->with('error', 'নতুন পাসওয়ার্ড আগেরটির মতো হওয়া যাবে না।');
        }

        $me->password = Hash::make($request->newPass);
        $me->session_version = (int) ($me->session_version ?? 0) + 1;
        $me->save();
        // এই সেশন চালু থাকবে, অন্য সব সেশন বন্ধ
        Session::put('session_version', (int) $me->session_version);
        AuditLogger::log('employee.password_change', $me);

        return redirect()->route('userProfile')->with('success', 'পাসওয়ার্ড বদলানো হয়েছে। অন্য কম্পিউটারের খোলা সেশন বন্ধ হয়ে গেছে।');
    }
}
