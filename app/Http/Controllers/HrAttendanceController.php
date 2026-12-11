<?php

namespace App\Http\Controllers;

use App\Models\StaffAttendance;
use App\Models\StaffEmployee;
use App\Support\AuditLogger;
use App\Support\BnFormat;
use App\Support\CurrentEmployee;
use App\Support\OfficeHours;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * দৈনিক হাজিরা শিট আর মাসিক হাজিরার ছক।
 */
class HrAttendanceController extends Controller
{
    public const STATUSES = ['present' => 'উপস্থিত', 'late' => 'দেরি', 'absent' => 'অনুপস্থিত', 'leave' => 'ছুটি'];

    public function day(Request $request)
    {
        $date = $this->date($request->get('date'));
        $staff = StaffEmployee::where('status', 'active')->orderBy('full_name')->get();
        $records = StaffAttendance::whereDate('attendance_date', $date->toDateString())->get()->keyBy('staff_employee_id');
        $markers = \App\Models\BankEmployee::whereIn('id', $records->pluck('marked_by')->filter()->unique())->pluck('name', 'id');

        return view('adminPanel.hr.attendance-day', [
            'date' => $date,
            'staff' => $staff,
            'records' => $records,
            'markers' => $markers,
            'hours' => OfficeHours::get(),
            'isOff' => OfficeHours::isOffDay($date),
        ]);
    }

    public function saveDay(Request $request)
    {
        $request->validate([
            'date' => ['required', 'date'],
            'rows' => ['nullable', 'array'],
            'rows.*.status' => ['nullable', 'in:present,late,absent,leave'],
            'rows.*.check_in' => ['nullable', 'date_format:H:i'],
            'rows.*.check_out' => ['nullable', 'date_format:H:i'],
            'rows.*.note' => ['nullable', 'string', 'max:255'],
        ], [
            'rows.*.check_in.date_format' => 'আসার সময় ঠিক ফরম্যাটে দিন (যেমন 09:30)।',
            'rows.*.check_out.date_format' => 'যাওয়ার সময় ঠিক ফরম্যাটে দিন (যেমন 17:30)।',
        ]);

        $date = $this->date($request->input('date'));
        if ($date->gt(Carbon::today())) {
            return back()->with('error', 'ভবিষ্যতের তারিখের হাজিরা দেওয়া যায় না।')->withInput();
        }

        $adminId = CurrentEmployee::get()?->id;
        $activeIds = StaffEmployee::where('status', 'active')->pluck('id')->all();
        $existing = StaffAttendance::whereDate('attendance_date', $date->toDateString())->get()->keyBy('staff_employee_id');
        $saved = 0;

        foreach ((array) $request->input('rows', []) as $employeeId => $row) {
            $employeeId = (int) $employeeId;
            if (!in_array($employeeId, $activeIds, true) || empty($row['status'])) {
                continue;
            }

            $new = [
                'status' => $row['status'],
                'check_in_time' => $this->time($row['check_in'] ?? null),
                'check_out_time' => $this->time($row['check_out'] ?? null),
                'note' => filled($row['note'] ?? null) ? trim($row['note']) : null,
            ];

            $rec = $existing->get($employeeId);
            if ($rec) {
                $same = $rec->status === $new['status']
                    && substr((string) $rec->check_in_time, 0, 5) === substr((string) $new['check_in_time'], 0, 5)
                    && substr((string) $rec->check_out_time, 0, 5) === substr((string) $new['check_out_time'], 0, 5)
                    && (string) $rec->note === (string) $new['note'];
                if ($same) {
                    continue; // বদলায়নি — কে দিয়েছে সেটা ঠিক থাকুক
                }
                $old = $rec->only(['status', 'check_in_time', 'check_out_time', 'note']);
                $rec->fill($new + ['marked_by' => $adminId])->save();
                AuditLogger::log('attendance.update', $rec, $old, $new);
            } else {
                $rec = StaffAttendance::create($new + [
                    'staff_employee_id' => $employeeId,
                    'attendance_date' => $date->toDateString(),
                    'marked_by' => $adminId,
                ]);
                AuditLogger::log('attendance.create', $rec, null, $new);
            }
            $saved++;
        }

        return redirect()->route('hrAttendanceDay', ['date' => $date->toDateString()])
            ->with('success', $saved > 0 ? BnFormat::digits($saved) . ' জনের হাজিরা সংরক্ষণ হয়েছে।' : 'কোনো পরিবর্তন নেই।');
    }

    public function month(Request $request)
    {
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->get('month')) ? $request->get('month') : date('Y-m');
        $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $staff = StaffEmployee::where('status', 'active')->orderBy('full_name')->get();
        $recs = StaffAttendance::whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])->get()
            ->groupBy('staff_employee_id')
            ->map(fn ($g) => $g->keyBy(fn ($r) => Carbon::parse($r->attendance_date)->toDateString()));

        return view('adminPanel.hr.attendance-month', [
            'month' => $month,
            'start' => $start,
            'end' => $end,
            'staff' => $staff,
            'recs' => $recs,
            'hours' => OfficeHours::get(),
        ]);
    }

    private function date(?string $value): Carbon
    {
        try {
            return filled($value) ? Carbon::parse($value)->startOfDay() : Carbon::today();
        } catch (\Throwable $e) {
            return Carbon::today();
        }
    }

    private function time(?string $value): ?string
    {
        return filled($value) ? $value . ':00' : null;
    }
}
