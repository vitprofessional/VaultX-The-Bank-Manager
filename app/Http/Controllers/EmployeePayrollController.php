<?php

namespace App\Http\Controllers;

use App\Models\BankEmployee;
use App\Models\Payroll;
use App\Models\ServerConfig;
use App\Models\StaffAttendance;
use App\Models\StaffEmployee;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Session;
use App\Support\AuditLogger;

class EmployeePayrollController extends Controller
{
    public function deleteEmployee($id)
    {
        $employee = StaffEmployee::findOrFail($id);

        if (!$this->isSuperAdmin()) {
            return back()->with('error', 'কর্মীর প্রোফাইল শুধু সুপার অ্যাডমিন মুছতে পারেন।');
        }

        // বেতনের ইতিহাস হারাতে না দিতে: বেতনের রেকর্ড থাকলে মোছা যাবে না, নিষ্ক্রিয় করতে হবে।
        if ($employee->payrolls()->exists()) {
            return back()->with('error', $employee->full_name . '-এর বেতনের রেকর্ড আছে, তাই মোছা যাবে না। অবস্থা "নিষ্ক্রিয়" করে দিন।');
        }

        if (!empty($employee->avatar_path)) {
            $avatarFullPath = public_path($employee->avatar_path);
            if (File::exists($avatarFullPath)) {
                File::delete($avatarFullPath);
            }
        }

        $old = $employee->toArray();
        $employee->delete();
        AuditLogger::log('staff.delete', $employee, $old, null);

        return redirect()->route('hrEmployeeIndex')->with('success', 'কর্মীর প্রোফাইল মুছে ফেলা হয়েছে।');
    }

    public function resetEmployeeDeviceBinding($id)
    {
        if (!$this->isSuperAdmin()) {
            return back()->with('error', 'কম্পিউটার বদলের অনুমতি শুধু সুপার অ্যাডমিন দিতে পারেন।');
        }

        if (!Schema::hasColumn('staff_employees', 'device_fingerprint') || !Schema::hasColumn('staff_employees', 'device_bound_at')) {
            return back()->with('error', 'ডিভাইস যুক্ত করার কলাম নেই। আগে php artisan migrate চালান।');
        }

        $employee = StaffEmployee::findOrFail($id);
        $employee->device_fingerprint = null;
        $employee->device_bound_at = null;
        $employee->save();
        AuditLogger::log('staff.device_reset', $employee, null, null, $employee->full_name . '-এর যুক্ত কম্পিউটার ছাড়া হয়েছে');

        return back()->with('success', $employee->full_name . '-কে নতুন কম্পিউটার থেকে লগইনের অনুমতি দেওয়া হয়েছে।');
    }

    public function deletePayroll($id)
    {
        $payroll = Payroll::findOrFail($id);
        $old = $payroll->toArray();
        $payroll->delete();
        AuditLogger::log('payroll.delete', $payroll, $old, null);

        return back()->with('success', 'বেতনের রেকর্ড মুছে ফেলা হয়েছে।');
    }

    private function currentAdminId(): ?int
    {
        if (Session::has('superAdmin')) {
            return BankEmployee::find(Session::get('superAdmin'))?->id;
        }

        if (Session::has('generalAdmin')) {
            return BankEmployee::find(Session::get('generalAdmin'))?->id;
        }

        if (Session::has('manager')) {
            return BankEmployee::find(Session::get('manager'))?->id;
        }

        if (Session::has('cashier')) {
            return BankEmployee::find(Session::get('cashier'))?->id;
        }

        return null;
    }


    private function isSuperAdmin(): bool
    {
        return Session::has('superAdmin');
    }

}
