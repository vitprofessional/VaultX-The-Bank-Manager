<?php

namespace App\Http\Controllers;

use App\Models\Payroll;
use App\Models\StaffEmployee;
use App\Support\AuditLogger;
use App\Support\BnFormat;
use App\Support\CurrentEmployee;
use App\Support\PayrollCalculator as Calc;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * মাসিক বেতন শিট: খসড়া তৈরি, কর্মী ধরে বেতন সাজানো, পরিশোধ।
 * বেতন আপাতত ক্যাশ বইয়ে ওঠে না।
 */
class HrPayrollController extends Controller
{
    private function build(Request $request): array
    {
        $month = $this->month($request->get('month'));
        $payrolls = Payroll::with('employee')->where('payroll_month', $month)->get()
            ->sortBy(fn ($p) => $p->employee->full_name ?? '')->values();

        // পরিশোধ হয়নি এমন বেতন হাজিরার সাথে মিলিয়ে দেখানো হয়; পরিশোধিত বেতন যেমন ছিল তেমন থাকে
        $rows = $payrolls->map(function (Payroll $p) use ($month) {
            if (Calc::isLocked($p) || !$p->employee) {
                return ['p' => $p, 'live' => null];
            }
            $live = Calc::compute($p->employee, $month, [
                'allowance' => $p->allowance, 'bonus' => $p->bonus, 'loan' => $p->loan,
                'other_deduction' => $p->other_deduction, 'attendance_cut_mode' => $p->attendance_cut_mode,
                'attendance_deduction' => $p->attendance_deduction,
            ]);

            return ['p' => $p, 'live' => $live];
        });

        $missing = StaffEmployee::where('status', 'active')
            ->whereNotIn('id', $payrolls->pluck('staff_employee_id'))->orderBy('full_name')->get();

        $selected = $rows->firstWhere(fn ($r) => (int) $r['p']->id === (int) $request->get('p')) ?? $rows->first();

        $net = fn ($r) => (float) ($r['live']['net_salary'] ?? $r['p']->net_salary);

        return [
            'month' => $month,
            'rows' => $rows,
            'missing' => $missing,
            'selected' => $selected,
            'totals' => [
                'net' => $rows->sum($net),
                'paid' => $rows->filter(fn ($r) => $r['p']->payment_status === 'paid')->sum($net),
                'due' => $rows->filter(fn ($r) => $r['p']->payment_status !== 'paid')->sum($net),
                'dueCount' => $rows->filter(fn ($r) => $r['p']->payment_status !== 'paid')->count(),
                'holdCount' => $rows->filter(fn ($r) => $r['p']->payment_status === 'hold')->count(),
                'waived' => $rows->sum(fn ($r) => ($r['live']['attendance_cut_mode'] ?? $r['p']->attendance_cut_mode) === 'waive'
                    ? (float) ($r['live']['attendance_deduction_calc'] ?? $r['p']->attendance_deduction_calc) : 0),
                'waivedCount' => $rows->filter(fn ($r) => ($r['live']['attendance_cut_mode'] ?? $r['p']->attendance_cut_mode) === 'waive'
                    && (float) ($r['live']['attendance_deduction_calc'] ?? $r['p']->attendance_deduction_calc) > 0)->count(),
            ],
            'isSuper' => CurrentEmployee::role() === CurrentEmployee::SUPER_ADMIN,
        ];
    }

    public function index(Request $request)
    {
        return view('adminPanel.hr.payroll', $this->build($request));
    }

    public function print(Request $request)
    {
        return view('adminPanel.hr.payroll-print', $this->build($request));
    }

    /** সক্রিয় সব কর্মীর খসড়া বানায়; পরিশোধ হয়নি এমন খসড়া হাজিরা অনুযায়ী নতুন করে হিসাব করে। */
    public function generate(Request $request)
    {
        $month = $this->month($request->input('month'));
        $adminId = CurrentEmployee::get()?->id;
        $created = 0;
        $refreshed = 0;

        foreach (StaffEmployee::where('status', 'active')->get() as $emp) {
            $p = Payroll::where('staff_employee_id', $emp->id)->where('payroll_month', $month)->first();

            if (!$p) {
                $c = Calc::compute($emp, $month);
                $p = Payroll::create(Calc::columns($c) + [
                    'staff_employee_id' => $emp->id, 'payroll_month' => $month,
                    'payment_status' => 'pending', 'generated_by' => $adminId,
                ]);
                AuditLogger::log('payroll.create', $p, null, ['month' => $month, 'net' => $c['net_salary']]);
                $created++;
            } elseif (!Calc::isLocked($p)) {
                $c = Calc::compute($emp, $month, [
                    'allowance' => $p->allowance, 'bonus' => $p->bonus, 'loan' => $p->loan,
                    'other_deduction' => $p->other_deduction, 'attendance_cut_mode' => $p->attendance_cut_mode,
                    'attendance_deduction' => $p->attendance_deduction,
                ]);
                $p->update(Calc::columns($c));
                $refreshed++;
            }
        }

        return redirect()->route('hrPayroll', ['month' => $month])
            ->with('success', BnFormat::digits($created) . 'টি নতুন খসড়া তৈরি হয়েছে, ' . BnFormat::digits($refreshed) . 'টি হাজিরা অনুযায়ী হালনাগাদ হয়েছে।');
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'staff_employee_id' => ['required', 'exists:staff_employees,id'],
            'payroll_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'allowance' => ['nullable', 'numeric', 'min:0'],
            'bonus' => ['nullable', 'numeric', 'min:0'],
            'loan' => ['nullable', 'numeric', 'min:0'],
            'other_deduction' => ['nullable', 'numeric', 'min:0'],
            'attendance_cut_mode' => ['required', 'in:full,waive,custom'],
            'attendance_cut_custom' => ['nullable', 'numeric', 'min:0'],
            'payment_status' => ['required', 'in:pending,paid,hold'],
            'payment_date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'allowance.numeric' => 'ভাতার অঙ্ক সংখ্যায় দিন।',
            'bonus.numeric' => 'বোনাসের অঙ্ক সংখ্যায় দিন।',
            'loan.numeric' => 'অগ্রিম ফেরতের অঙ্ক সংখ্যায় দিন।',
            'other_deduction.numeric' => 'অন্যান্য কাটার অঙ্ক সংখ্যায় দিন।',
            'attendance_cut_custom.numeric' => 'হাজিরার কাটার অঙ্ক সংখ্যায় দিন।',
        ]);

        $emp = StaffEmployee::findOrFail($data['staff_employee_id']);
        $p = Payroll::where('staff_employee_id', $emp->id)->where('payroll_month', $data['payroll_month'])->first();

        if (Calc::isLocked($p)) {
            return back()->with('error', 'এই বেতন পরিশোধ হয়ে গেছে, তাই বদলানো যাবে না। বদলাতে চাইলে আগে "পরিশোধ বাতিল" করুন।');
        }

        if ($data['attendance_cut_mode'] === 'custom' && !filled($data['attendance_cut_custom'] ?? null)) {
            return back()->withErrors(['attendance_cut_custom' => 'কত টাকা কাটবেন সেই অঙ্কটা দিন।'])->withInput();
        }

        $c = Calc::compute($emp, $data['payroll_month'], [
            'allowance' => $data['allowance'] ?? 0, 'bonus' => $data['bonus'] ?? 0,
            'loan' => $data['loan'] ?? 0, 'other_deduction' => $data['other_deduction'] ?? 0,
            'attendance_cut_mode' => $data['attendance_cut_mode'],
            'attendance_deduction' => $data['attendance_cut_custom'] ?? 0,
        ]);

        $status = $data['payment_status'];
        $date = $status === 'paid' ? ($data['payment_date'] ?? date('Y-m-d')) : ($data['payment_date'] ?? null);
        $old = $p?->only(['payment_status', 'net_salary', 'attendance_cut_mode']);

        $p = Payroll::updateOrCreate(
            ['staff_employee_id' => $emp->id, 'payroll_month' => $data['payroll_month']],
            Calc::columns($c) + [
                'payment_status' => $status, 'payment_date' => $date, 'note' => $data['note'] ?? null,
                'generated_by' => CurrentEmployee::get()?->id,
            ]
        );

        AuditLogger::log(
            $status === 'paid' ? 'payroll.paid' : 'payroll.update', $p, $old,
            ['status' => $status, 'net' => $c['net_salary'], 'cut' => $c['attendance_cut_mode']],
            $emp->full_name . ' · ' . $data['payroll_month']
        );

        return redirect()->route('hrPayroll', ['month' => $data['payroll_month'], 'p' => $p->id])
            ->with('success', $status === 'paid'
                ? $emp->full_name . '-এর বেতন "পরিশোধিত" হিসেবে সংরক্ষণ হয়েছে।'
                : $emp->full_name . '-এর বেতন সংরক্ষণ হয়েছে।');
    }

    public function reopen($id)
    {
        $p = Payroll::with('employee')->findOrFail($id);
        if ($p->payment_status === 'paid') {
            $p->update(['payment_status' => 'pending', 'payment_date' => null]);
            AuditLogger::log('payroll.reopen', $p, ['status' => 'paid'], ['status' => 'pending'], ($p->employee->full_name ?? '') . ' · ' . $p->payroll_month);
        }

        return redirect()->route('hrPayroll', ['month' => $p->payroll_month, 'p' => $p->id])
            ->with('success', 'পরিশোধ বাতিল করা হয়েছে। এখন বেতন সাজানো যাবে।');
    }

    private function month(?string $m): string
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $m) ? $m : date('Y-m');
    }
}
