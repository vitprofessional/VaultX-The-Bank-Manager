<?php

namespace App\Support;

use App\Models\Payroll;
use App\Models\StaffAttendance;
use App\Models\StaffEmployee;
use Carbon\Carbon;

/**
 * মাসিক বেতনের হিসাব এক জায়গায়।
 *
 * হাজিরার কাটার নিয়ম (config/hr.php): অনুপস্থিত = মূল বেতন ÷ ২৬, দেরি = তার ¼, ছুটি = তার ½।
 * কাটার ধরন: full = পুরো কাটা, waive = মাফ, custom = অ্যাডমিনের দেওয়া অঙ্ক।
 */
class PayrollCalculator
{
    public const MODES = ['full', 'waive', 'custom'];

    /** মাসের হাজিরার সারাংশ। */
    public static function attendance(StaffEmployee $e, string $month): array
    {
        $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $rows = StaffAttendance::where('staff_employee_id', $e->id)
            ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
            ->get();

        // কাজের দিন (সাপ্তাহিক ছুটি বাদে), আজ পর্যন্ত, যেদিন হাজিরা দেওয়া হয়নি
        $hours = OfficeHours::get();
        $last = $end->copy()->min(Carbon::today());
        if ($e->joined_at && Carbon::parse($e->joined_at)->gt($start)) {
            $from = Carbon::parse($e->joined_at)->startOfDay();
        } else {
            $from = $start->copy();
        }
        $marked = $rows->map(fn ($r) => Carbon::parse($r->attendance_date)->toDateString())->all();
        $unmarked = 0;
        for ($d = $from->copy(); $d->lte($last); $d->addDay()) {
            if (!OfficeHours::isOffDay($d, $hours) && !in_array($d->toDateString(), $marked, true)) {
                $unmarked++;
            }
        }

        return [
            'present' => $rows->where('status', 'present')->count(),
            'late' => $rows->where('status', 'late')->count(),
            'absent' => $rows->where('status', 'absent')->count(),
            'leave' => $rows->where('status', 'leave')->count(),
            'unmarked' => $unmarked,
        ];
    }

    /** নিয়ম অনুযায়ী হাজিরার কাটা (মাফ/অন্য অঙ্ক ধরার আগে)। */
    public static function ruleCut(float $basic, array $att): float
    {
        $cfg = config('hr.attendance', []);
        $days = max(1, (int) ($cfg['working_days'] ?? 26));
        $daily = $basic / $days;

        return round(
            $att['absent'] * $daily
            + $att['late'] * $daily * (float) ($cfg['late_penalty_factor'] ?? 0.25)
            + $att['leave'] * $daily * (float) ($cfg['leave_penalty_factor'] ?? 0.5),
            2
        );
    }

    /**
     * @param array $in  allowance, bonus, loan, other_deduction, attendance_cut_mode, attendance_deduction (custom হলে)
     */
    public static function compute(StaffEmployee $e, string $month, array $in = []): array
    {
        $att = self::attendance($e, $month);
        $basic = (float) $e->basic_salary;
        $rule = self::ruleCut($basic, $att);

        $mode = $in['attendance_cut_mode'] ?? 'full';
        $mode = in_array($mode, self::MODES, true) ? $mode : 'full';
        $allowance = max(0, (float) ($in['allowance'] ?? $e->monthly_allowance ?? 0));
        $bonus = max(0, (float) ($in['bonus'] ?? 0));
        $loan = max(0, (float) ($in['loan'] ?? 0));
        $other = max(0, (float) ($in['other_deduction'] ?? 0));

        $cut = match ($mode) {
            'waive' => 0.0,
            'custom' => max(0, (float) ($in['attendance_deduction'] ?? 0)),
            default => $rule,
        };

        $gross = $basic + $allowance + $bonus;
        $net = max(0, round($gross - $cut - $loan - $other, 2));

        return [
            'att' => $att,
            'basic_salary' => $basic,
            'allowance' => $allowance,
            'bonus' => $bonus,
            'loan' => $loan,
            'other_deduction' => $other,
            'attendance_cut_mode' => $mode,
            'attendance_deduction_calc' => $rule,
            'attendance_deduction' => $cut,
            'gross_salary' => $gross,
            'net_salary' => $net,
        ];
    }

    /** Payroll মডেলে বসানোর কলাম। */
    public static function columns(array $c): array
    {
        return [
            'basic_salary' => $c['basic_salary'],
            'present_days' => $c['att']['present'],
            'late_days' => $c['att']['late'],
            'absent_days' => $c['att']['absent'],
            'leave_days' => $c['att']['leave'],
            'allowance' => $c['allowance'],
            'bonus' => $c['bonus'],
            'overtime' => 0,
            'tax' => 0,
            'deduction' => 0,
            'loan' => $c['loan'],
            'other_deduction' => $c['other_deduction'],
            'attendance_cut_mode' => $c['attendance_cut_mode'],
            'attendance_deduction_calc' => $c['attendance_deduction_calc'],
            'attendance_deduction' => $c['attendance_deduction'],
            'gross_salary' => $c['gross_salary'],
            'net_salary' => $c['net_salary'],
        ];
    }

    /** পরিশোধিত বেতন বদলানো যাবে না (ইতিহাস ঠিক রাখতে)। */
    public static function isLocked(?Payroll $p): bool
    {
        return $p && $p->payment_status === 'paid';
    }
}
