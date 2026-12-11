<?php

namespace App\Http\Controllers;

use App\Models\BankCapital;
use App\Models\BankEmployee;
use App\Models\DayClosing;
use App\Models\DebitCredit;
use App\Models\StaffAttendance;
use App\Models\StaffEmployee;
use App\Support\CurrentEmployee;
use App\Support\ModuleRegistry;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    /**
     * আইকন-ভিত্তিক হোম ড্যাশবোর্ড।
     */
    public function index()
    {
        $today = now()->toDateString();
        $cashierIds = $this->scopeCashierIds();

        $capitals = BankCapital::whereDate('created_at', $today)->whereIn('employee_id', $cashierIds)->get();
        $transactions = DebitCredit::whereDate('created_at', $today)->whereIn('employee_id', $cashierIds)->orderBy('id', 'desc')->get();

        $credit = $transactions->where('txnType', 'Credit');
        $debit = $transactions->where('txnType', 'Debit');
        $opening = (float) $capitals->sum('ob');
        $openingCash = (float) $capitals->sum('cb');
        $final = $opening + $openingCash + (float) $credit->sum('amount') - (float) $debit->sum('amount');

        $closedToday = Schema::hasTable('day_closings')
            ? DayClosing::whereDate('close_date', $today)->whereIn('employee_id', $cashierIds)->count()
            : 0;

        return view('adminPanel.dashboard', [
            'quickAccess' => ModuleRegistry::quickAccess(),
            'modules' => ModuleRegistry::modules(),
            'stats' => [
                'opening' => $opening,
                'openingCash' => $openingCash,
                'credit' => (float) $credit->sum('amount'),
                'creditCount' => $credit->count(),
                'debit' => (float) $debit->sum('amount'),
                'debitCount' => $debit->count(),
                'final' => $final,
                'cashierCount' => count($cashierIds),
                'closedToday' => $closedToday,
                'isCashier' => CurrentEmployee::isCashier(),
            ],
            'hourly' => $this->hourly($transactions),
            'attention' => $this->attention($cashierIds, $capitals),
            'latest' => $transactions->take(6),
            'cashierNames' => BankEmployee::whereIn('id', $cashierIds)->pluck('name', 'id'),
        ]);
    }

    /**
     * একটি মডিউলের মেনু পেজ।
     */
    public function module(string $slug)
    {
        $module = ModuleRegistry::find($slug);
        if (!$module) {
            return redirect()->route('home')->with('error', 'এই মডিউল আপনার জন্য খোলা নেই।');
        }

        return view('adminPanel.module', ['module' => $module]);
    }

    /**
     * ক্যাশিয়ার নিজের হিসাব দেখবেন; অন্যরা সব ক্যাশিয়ারের যোগফল।
     */
    private function scopeCashierIds(): array
    {
        if (CurrentEmployee::isCashier()) {
            return [CurrentEmployee::id()];
        }

        return BankEmployee::where('profileType', CurrentEmployee::CASHIER)->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * ঘণ্টা অনুযায়ী জমা ও উত্তোলন (চার্টের জন্য)।
     */
    private function hourly($transactions): array
    {
        $buckets = [];
        foreach ($transactions as $txn) {
            $hour = (int) $txn->created_at->format('G');
            $buckets[$hour] ??= ['credit' => 0.0, 'debit' => 0.0];
            $buckets[$hour][$txn->txnType === 'Credit' ? 'credit' : 'debit'] += (float) $txn->amount;
        }

        $start = min(9, empty($buckets) ? 9 : min(array_keys($buckets)));
        $end = max(18, empty($buckets) ? 18 : max(array_keys($buckets)));

        $max = 0;
        foreach ($buckets as $bucket) {
            $max = max($max, $bucket['credit'], $bucket['debit']);
        }

        $rows = [];
        for ($h = $start; $h <= $end; $h++) {
            $bucket = $buckets[$h] ?? ['credit' => 0.0, 'debit' => 0.0];
            $label = ($h % 12 === 0 ? 12 : $h % 12) . ($h < 12 ? 'AM' : 'PM');
            $rows[] = [
                'label' => $label,
                'credit' => $bucket['credit'],
                'debit' => $bucket['debit'],
                'creditPct' => $max > 0 ? round($bucket['credit'] / $max * 100) : 0,
                'debitPct' => $max > 0 ? round($bucket['debit'] / $max * 100) : 0,
            ];
        }

        return $rows;
    }

    /**
     * "যা দেখা দরকার" তালিকা।
     */
    private function attention(array $cashierIds, $capitals): array
    {
        $items = [];
        $canCash = CurrentEmployee::isCashier() || CurrentEmployee::isSuperAdmin();

        $missingOpening = count($cashierIds) - $capitals->pluck('employee_id')->unique()->count();
        if ($missingOpening > 0 && $canCash) {
            $items[] = ['label' => 'আজকের ওপেনিং হিসাব দেওয়া হয়নি', 'count' => $missingOpening, 'route' => 'cashBook', 'icon' => 'fa-calculator', 'palette' => 'finance'];
        }

        $missingEod = $capitals->filter(fn ($c) => $c->lastBalance === null || $c->lastBalance === '')->count();
        if ($missingEod > 0 && $canCash) {
            $items[] = ['label' => 'EOD ব্যালেন্স (Last Balance) দেওয়া বাকি', 'count' => $missingEod, 'route' => 'cashBook', 'icon' => 'fa-scale-balanced', 'palette' => 'result'];
        }

        if (Schema::hasTable('day_closings')) {
            $recent = BankCapital::whereIn('employee_id', $cashierIds)
                ->whereDate('created_at', '<', now()->toDateString())
                ->whereDate('created_at', '>=', now()->subDays(30)->toDateString())
                ->get(['employee_id', 'created_at']);

            $closed = DayClosing::whereIn('employee_id', $cashierIds)
                ->whereDate('close_date', '>=', now()->subDays(30)->toDateString())
                ->get(['employee_id', 'close_date'])
                ->map(fn ($c) => $c->employee_id . '|' . $c->close_date->toDateString())
                ->flip();

            $pending = $recent->filter(fn ($c) => !isset($closed[$c->employee_id . '|' . $c->created_at->toDateString()]))->count();
            if ($pending > 0) {
                $items[] = ['label' => 'আগের দিনের হিসাব ক্লোজ করা বাকি', 'count' => $pending, 'route' => 'generateReport', 'icon' => 'fa-lock-open', 'palette' => 'attendance'];
            }
        }

        if (!CurrentEmployee::isCashier() && Schema::hasTable('staff_employees') && Schema::hasTable('staff_attendances')) {
            $activeStaff = StaffEmployee::where('status', 'active')->count();
            $marked = StaffAttendance::whereDate('attendance_date', now()->toDateString())->count();
            if ($activeStaff - $marked > 0) {
                $items[] = ['label' => 'আজকের হাজিরা দেওয়া বাকি', 'count' => $activeStaff - $marked, 'route' => 'hrAttendanceDay', 'icon' => 'fa-calendar-check', 'palette' => 'attendance'];
            }
        }

        return $items;
    }
}
