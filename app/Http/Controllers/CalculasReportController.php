<?php

namespace App\Http\Controllers;

use App\Models\BankCapital;
use App\Models\BankEmployee;
use App\Models\DayClosing;
use App\Models\DebitCredit;
use App\Support\AuditLogger;
use App\Support\BnFormat;
use App\Support\CurrentEmployee;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class CalculasReportController extends Controller
{
    public function generateReport(Request $requ)
    {
        // দিন ক্লোজ/রিওপেনের পর একই রিপোর্টে ফেরত আসার জন্য
        if ($requ->filled('date')) {
            return $this->renderReport($requ->get('cashierId'), $requ->get('date'));
        }

        // সরাসরি খুললে আজকের রিপোর্ট দেখানো (ক্যাশিয়ার নিজের, সুপার অ্যাডমিন প্রথম ক্যাশিয়ারের)
        if (CurrentEmployee::isCashier()) {
            return $this->renderReport(null, now()->toDateString());
        }
        if (CurrentEmployee::isSuperAdmin()) {
            $firstCashier = BankEmployee::where('profileType', CurrentEmployee::CASHIER)->orderBy('name')->value('id');
            if ($firstCashier) {
                return $this->renderReport($firstCashier, now()->toDateString());
            }
        }

        return view('adminPanel.reportGenerate');
    }

    public function getData(Request $requ)
    {
        $requ->validate([
            'reportDate' => ['required', 'date'],
            'employeeId' => ['nullable', 'integer'],
        ]);

        return $this->renderReport($requ->employeeId, $requ->reportDate);
    }

    private function renderReport($requestedCashierId, $reportDate)
    {
        $employee_id = $this->reportCashierId($requestedCashierId);
        if (!$employee_id) {
            return redirect()->route('generateReport')->with('error', 'রিপোর্ট দেখতে একজন ক্যাশিয়ার বাছাই করুন।');
        }

        try {
            $dateToday = Carbon::parse($reportDate)->toDateString();
        } catch (\Throwable $e) {
            return redirect()->route('generateReport')->with('error', 'তারিখটি সঠিক নয়।');
        }

        return view('adminPanel.reportGenerate', array_merge(
            $this->buildSummary($employee_id, $dateToday),
            [
                'reportDate' => $dateToday,
                'reportCashierId' => $employee_id,
                'reportCashier' => BankEmployee::find($employee_id),
                'closing' => $this->closingFor($employee_id, $dateToday),
                'canClose' => $this->canClose($employee_id, $dateToday),
            ]
        ));
    }

    /**
     * দিন ক্লোজ: হিসাবের একটি স্থায়ী কপি রাখা হয় এবং ঐ দিনের এন্ট্রি লক হয়ে যায়।
     */
    public function closeDay(Request $requ)
    {
        $requ->validate([
            'employeeId' => ['required', 'integer'],
            'closeDate' => ['required', 'date', 'before_or_equal:today'],
            'countedCash' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'differenceNote' => ['nullable', 'string', 'max:500'],
        ], [
            'countedCash.required' => 'ড্রয়ারের ক্যাশ গুনে "গুনে পাওয়া ক্যাশ" ঘরে লিখুন।',
            'countedCash.numeric' => 'গুনে পাওয়া ক্যাশ সঠিক সংখ্যায় লিখুন।',
            'countedCash.min' => 'গুনে পাওয়া ক্যাশ মাইনাস হতে পারে না।',
        ]);

        if (!Schema::hasTable('day_closings')) {
            return back()->with('error', 'Day close টেবিল নেই। আগে php artisan migrate চালান।');
        }

        $cashierId = $this->reportCashierId($requ->employeeId);
        $date = Carbon::parse($requ->closeDate)->toDateString();

        if (!$cashierId || !$this->canClose($cashierId, $date)) {
            return back()->with('error', 'এই দিন ক্লোজ করার অনুমতি আপনার নেই।');
        }

        if ($this->closingFor($cashierId, $date)) {
            return back()->with('error', 'এই দিন আগেই ক্লোজ করা হয়েছে।');
        }

        $summary = $this->buildSummary($cashierId, $date);
        $capital = $summary['data'];

        if (!$capital) {
            return back()->with('error', 'এই দিনের ওপেনিং হিসাব পাওয়া যায়নি, তাই দিনটি ক্লোজ করা যাবে না।');
        }

        if ($capital->lastBalance === null || $capital->lastBalance === '') {
            return back()->with('error', 'দিন ক্লোজের আগে দৈনিক ওপেনিং হিসাব পেজে EOD ব্যালেন্স দিন।');
        }

        $liquid = (float) $capital->ob;
        $handCash = (float) $capital->cb;
        $credit = (float) $summary['creditTotal'];
        $debit = (float) $summary['debitTotal'];
        $final = $liquid + $handCash + $credit - $debit;
        $eodBalance = (float) $capital->lastBalance;
        $expectedCash = round($final - $eodBalance, 2);
        $countedCash = round((float) $requ->countedCash, 2);
        $difference = round($countedCash - $expectedCash, 2);
        $note = trim((string) $requ->differenceNote);

        // হিসাবের সাথে না মিললে কারণ লেখা বাধ্যতামূলক
        if (abs($difference) >= 0.01 && $note === '') {
            return back()
                ->withInput()
                ->withErrors(['differenceNote' => 'গোনা ক্যাশ হিসাবের সাথে মেলেনি। পার্থক্যের কারণ লিখুন।']);
        }

        $closing = DayClosing::create([
            'employee_id' => $cashierId,
            'close_date' => $date,
            'opening_balance' => $liquid,
            'opening_cash' => $handCash,
            'total_credit' => $credit,
            'total_debit' => $debit,
            'final_amount' => $final,
            'eod_balance' => $eodBalance,
            'eod_cash' => $expectedCash,
            'closed_by' => CurrentEmployee::id(),
        ] + (Schema::hasColumn('day_closings', 'counted_cash') ? [
            'counted_cash' => $countedCash,
            'cash_difference' => $difference,
            'difference_note' => $note !== '' ? $note : null,
        ] : []));

        AuditLogger::log('day.close', $closing, null, $closing->toArray());

        $message = 'দিনের হিসাব ক্লোজ করা হয়েছে। এই দিনের এন্ট্রিগুলো এখন লক।';
        if (abs($difference) >= 0.01) {
            $message .= ' ক্যাশ ' . BnFormat::amount(abs($difference)) . ' টাকা ' . ($difference < 0 ? 'কম (শর্ট)' : 'বেশি (ওভার)') . ' হিসেবে রেকর্ড হয়েছে।';
        }

        return $this->backToReport($cashierId, $date, 'success', $message);
    }

    /**
     * ক্লোজ করা দিন আবার খোলা — শুধু সুপার অ্যাডমিন।
     */
    public function reopenDay(Request $requ)
    {
        if (!CurrentEmployee::isSuperAdmin()) {
            return back()->with('error', 'শুধু সুপার অ্যাডমিন দিন রিওপেন করতে পারবেন।');
        }

        $requ->validate([
            'employeeId' => ['required', 'integer'],
            'closeDate' => ['required', 'date'],
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => 'রিওপেন করার কারণ লিখুন।',
        ]);

        $date = Carbon::parse($requ->closeDate)->toDateString();
        $closing = $this->closingFor((int) $requ->employeeId, $date);
        if (!$closing) {
            return back()->with('error', 'এই দিন ক্লোজ করা নেই।');
        }

        $old = $closing->toArray();
        $closing->delete();
        AuditLogger::log('day.reopen', $closing, $old, null, $requ->reason);

        return $this->backToReport((int) $requ->employeeId, $date, 'success', 'দিনটি রিওপেন করা হয়েছে। এখন এন্ট্রি বদলানো যাবে।');
    }

    private function backToReport(int $cashierId, string $date, string $type, string $message)
    {
        // POST-এর ফলাফল পেজে আবার একই রিপোর্ট দেখানো
        return redirect()->route('generateReport', ['cashierId' => $cashierId, 'date' => $date])->with($type, $message);
    }

    private function buildSummary(int $employee_id, string $date): array
    {
        $data = BankCapital::whereDate('created_at', $date)->where(['employee_id' => $employee_id])->first();

        $debit = DebitCredit::whereDate('created_at', $date)
            ->where(['employee_id' => $employee_id, 'txnType' => 'Debit'])
            ->orderBy('id', 'DESC')
            ->get();

        $credit = DebitCredit::whereDate('created_at', $date)
            ->where(['employee_id' => $employee_id, 'txnType' => 'Credit'])
            ->orderBy('id', 'DESC')
            ->get();

        return [
            'data' => $data,
            'debit' => $debit,
            'credit' => $credit,
            'creditTotal' => (float) $credit->sum('amount'),
            'debitTotal' => (float) $debit->sum('amount'),
        ];
    }

    private function closingFor(int $cashierId, string $date): ?DayClosing
    {
        if (!Schema::hasTable('day_closings')) {
            return null;
        }

        return DayClosing::where('employee_id', $cashierId)->whereDate('close_date', $date)->first();
    }

    private function canClose(int $cashierId, string $date): bool
    {
        if ($date > now()->toDateString()) {
            return false;
        }

        return CurrentEmployee::isSuperAdmin()
            || (CurrentEmployee::isCashier() && (int) CurrentEmployee::id() === $cashierId);
    }

    /**
     * সুপার অ্যাডমিন যেকোনো ক্যাশিয়ারের রিপোর্ট দেখবেন; অন্যরা শুধু নিজের।
     */
    private function reportCashierId($requestedId): ?int
    {
        if (CurrentEmployee::isSuperAdmin()) {
            if (empty($requestedId)) {
                return null;
            }

            return BankEmployee::where('id', (int) $requestedId)
                ->where('profileType', CurrentEmployee::CASHIER)
                ->exists() ? (int) $requestedId : null;
        }

        return CurrentEmployee::id();
    }
}
