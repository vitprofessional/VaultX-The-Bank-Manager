<?php

namespace App\Http\Controllers;

use App\Models\StaffAttendance;
use App\Models\StaffEmployee;
use App\Support\AuditLogger;
use App\Support\CurrentEmployee;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/**
 * কর্মীর তালিকা, যোগ ও পরিবর্তন।
 */
class HrStaffController extends Controller
{
    public function index(Request $request)
    {
        $filter = in_array($request->get('state'), ['active', 'inactive', 'all'], true) ? $request->get('state') : 'active';
        $all = StaffEmployee::orderBy('full_name')->get();
        $today = StaffAttendance::whereDate('attendance_date', date('Y-m-d'))->get()->keyBy('staff_employee_id');

        $list = $filter === 'all' ? $all : $all->where('status', $filter)->values();

        return view('adminPanel.hr.staff', [
            'all' => $all,
            'list' => $list,
            'filter' => $filter,
            'todayMap' => $today,
            'isSuper' => CurrentEmployee::role() === CurrentEmployee::SUPER_ADMIN,
        ]);
    }

    public function create()
    {
        return view('adminPanel.hr.staff-form', [
            'staff' => null,
            'code' => $this->generateCode(),
            'isSuper' => $this->isSuper(),
        ]);
    }

    public function edit($id)
    {
        $staff = StaffEmployee::findOrFail($id);
        $month = date('Y-m');
        $att = StaffAttendance::where('staff_employee_id', $staff->id)
            ->whereBetween('attendance_date', [$month . '-01', date('Y-m-t')])->get();
        $lastPaid = $staff->payrolls()->where('payment_status', 'paid')->orderByDesc('payroll_month')->first();

        return view('adminPanel.hr.staff-form', [
            'staff' => $staff,
            'code' => $staff->employee_code,
            'isSuper' => $this->isSuper(),
            'monthAtt' => [
                'present' => $att->where('status', 'present')->count(),
                'late' => $att->where('status', 'late')->count(),
                'absent' => $att->where('status', 'absent')->count(),
                'leave' => $att->where('status', 'leave')->count(),
            ],
            'lastPaid' => $lastPaid,
        ]);
    }

    public function save(Request $request)
    {
        $id = $request->input('employee_profile_id');

        $validated = $request->validate([
            'employee_profile_id' => ['nullable', 'integer'],
            'full_name' => ['required', 'string', 'max:255'],
            'employee_code' => ['required', 'string', 'max:60', Rule::unique('staff_employees', 'employee_code')->ignore($id)],
            'email' => ['nullable', 'email', 'max:255'],
            'mobile' => ['nullable', 'string', 'max:30'],
            'designation' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'joined_at' => ['nullable', 'date'],
            'basic_salary' => ['required', 'numeric', 'min:0'],
            'monthly_allowance' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:active,inactive'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'can_login' => ['nullable', 'in:1'],
            'attendance_access' => ['nullable', 'in:1'],
            'login_password' => ['nullable', 'string', 'min:6', 'max:64'],
        ], [
            'full_name.required' => 'কর্মীর নাম দিন।',
            'employee_code.unique' => 'এই কর্মী কোড আগেই ব্যবহার হয়েছে।',
            'basic_salary.required' => 'মূল বেতন দিন।',
            'login_password.min' => 'পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।',
            'avatar.max' => 'ছবি সর্বোচ্চ ২ MB হতে পারবে।',
            'avatar.image' => 'ছবি হিসেবে JPG, PNG বা WEBP দিন।',
        ]);

        $isNew = empty($id);
        $employee = $isNew ? new StaffEmployee() : StaffEmployee::findOrFail($id);
        $old = $isNew ? null : $employee->only(['full_name', 'designation', 'department', 'basic_salary', 'monthly_allowance', 'status', 'can_login', 'attendance_access']);

        if ($isNew) {
            $employee->created_by = CurrentEmployee::get()?->id;
            $employee->employee_code = $validated['employee_code'];
        }

        $employee->full_name = trim($validated['full_name']);
        $employee->email = $validated['email'] ?? null;
        $employee->mobile = $validated['mobile'] ?? null;
        $employee->designation = $validated['designation'] ?? null;
        $employee->department = $validated['department'] ?? null;
        $employee->joined_at = $validated['joined_at'] ?? null;
        $employee->basic_salary = $validated['basic_salary'];
        $employee->monthly_allowance = $validated['monthly_allowance'] ?? 0;
        $employee->status = $validated['status'];

        if ($this->isSuper() && $this->accessColumnsExist()) {
            $canLogin = $request->boolean('can_login');
            $employee->can_login = $canLogin;
            $employee->attendance_access = $request->boolean('attendance_access');

            if ($canLogin && empty($employee->login_password) && empty($validated['login_password'])) {
                return back()->withErrors(['login_password' => 'লগইন চালু করতে একটি পাসওয়ার্ড দিন।'])->withInput();
            }
            if (!empty($validated['login_password'])) {
                $employee->login_password = Hash::make($validated['login_password']);
            }
        }

        if ($request->hasFile('avatar')) {
            if (!Schema::hasColumn('staff_employees', 'avatar_path')) {
                return back()->with('error', 'ছবির কলাম নেই। আগে php artisan migrate চালান।')->withInput();
            }
            $employee->avatar_path = $this->storeAvatar($request->file('avatar'), $employee->avatar_path ?? null);
        }

        $employee->save();

        AuditLogger::log(
            $isNew ? 'staff.create' : 'staff.update',
            $employee,
            $old,
            $employee->only(['full_name', 'designation', 'department', 'basic_salary', 'monthly_allowance', 'status', 'can_login', 'attendance_access'])
        );

        return redirect()->route('hrEmployeeEdit', ['id' => $employee->id])
            ->with('success', $isNew ? 'নতুন কর্মী যোগ হয়েছে।' : 'কর্মীর তথ্য সংরক্ষণ হয়েছে।');
    }

    private function isSuper(): bool
    {
        return CurrentEmployee::role() === CurrentEmployee::SUPER_ADMIN;
    }

    private function accessColumnsExist(): bool
    {
        return Schema::hasColumn('staff_employees', 'can_login')
            && Schema::hasColumn('staff_employees', 'attendance_access')
            && Schema::hasColumn('staff_employees', 'login_password');
    }

    private function generateCode(): string
    {
        do {
            $code = 'EMP-' . date('Y') . random_int(1000, 9999);
        } while (StaffEmployee::where('employee_code', $code)->exists());

        return $code;
    }

    private function storeAvatar(UploadedFile $file, ?string $old = null): string
    {
        $dir = public_path('upload/employees');
        if (!File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $name = 'employee_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $file->move($dir, $name);

        if (!empty($old) && File::exists(public_path($old))) {
            File::delete(public_path($old));
        }

        return 'upload/employees/' . $name;
    }
}
