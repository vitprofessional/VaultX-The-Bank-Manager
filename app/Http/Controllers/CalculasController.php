<?php

namespace App\Http\Controllers;

use App\Models\BankCapital;
use App\Models\BankEmployee;
use App\Models\DayClosing;
use App\Models\DebitCredit;
use App\Support\AuditLogger;
use App\Support\CurrentEmployee;
use App\Support\DayCloseGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class CalculasController extends Controller
{
    private const MONEY_RULE = ['numeric', 'min:0', 'max:999999999999'];

    public function index(Request $request)
    {
        if (CurrentEmployee::isSuperAdmin()) {
            // ভিউয়ের মতোই: ক্যাশিয়ার বাছাই না থাকলে নামের ক্রমে প্রথম ক্যাশিয়ার
            $cashierId = CurrentEmployee::resolveCashierId($request->get('cashierId'))
                ?? BankEmployee::where('profileType', CurrentEmployee::CASHIER)->orderBy('name')->value('id');
        } else {
            $cashierId = CurrentEmployee::id();
        }

        return view('adminPanel.home', [
            'openingSuggestion' => $this->openingSuggestion($cashierId),
            'todayClosed' => DayCloseGuard::isClosed($cashierId, now()),
        ]);
    }

    public function editCalculas($id)
    {
        $record = BankCapital::find($id);
        if (!$record) {
            return redirect()->route('cashBook')->with('error', 'Sorry! Record not found');
        }

        if (!CurrentEmployee::canTouchCashierRecord($record->employee_id)) {
            return redirect()->route('cashBook')->with('error', 'এই রেকর্ড এডিট করার অনুমতি আপনার নেই।');
        }

        if ($reason = DayCloseGuard::denyReason($record->employee_id, $record->created_at)) {
            return redirect()->route('cashBook')->with('error', $reason);
        }

        return view('adminPanel.home', [
            'editRecord' => $record,
            'capitalId' => $record->id,
            'todayClosed' => false,
        ]);
    }

    public function saveCalculas(Request $requ)
    {
        $requ->validate([
            'liquid' => array_merge(['required'], self::MONEY_RULE),
            'handCash' => array_merge(['required'], self::MONEY_RULE),
        ]);

        $cashierId = CurrentEmployee::resolveCashierId($requ->employeeId);
        if (!$cashierId) {
            return back()->with('error', 'শুধু ক্যাশিয়ার বা সুপার অ্যাডমিন (ক্যাশিয়ার বেছে নিয়ে) এন্ট্রি দিতে পারবেন।');
        }

        if ($reason = DayCloseGuard::denyReason($cashierId, now())) {
            return back()->with('error', $reason);
        }

        $exists = BankCapital::where('employee_id', $cashierId)
            ->whereDate('created_at', now()->toDateString())
            ->exists();
        if ($exists) {
            return back()->with('error', 'আজকের হিসাব আগেই তৈরি করা হয়েছে। প্রয়োজনে Edit Record দিয়ে বদলান।');
        }

        $data = new BankCapital();
        $data->ob = $requ->liquid;
        $data->cb = $requ->handCash;
        $data->employee_id = $cashierId;

        if ($data->save()) {
            AuditLogger::log('capital.create', $data, null, $data->toArray());
            return back()->with('success', 'আজকের ওপেনিং সংরক্ষণ করা হয়েছে।');
        }

        return back()->with('error', 'Sorry! There was an error. Please try later');
    }

    public function updateCalculas(Request $requ)
    {
        $requ->validate([
            'capitalId' => ['required', 'integer'],
            'liquid' => array_merge(['required'], self::MONEY_RULE),
            'handCash' => array_merge(['required'], self::MONEY_RULE),
            'lastBalance' => array_merge(['nullable'], self::MONEY_RULE),
        ]);

        $data = BankCapital::find($requ->capitalId);
        if (!$data) {
            return back()->with('error', 'Sorry! Record not found');
        }

        if (!CurrentEmployee::canTouchCashierRecord($data->employee_id)) {
            return back()->with('error', 'এই রেকর্ড এডিট করার অনুমতি আপনার নেই।');
        }

        if ($reason = DayCloseGuard::denyReason($data->employee_id, $data->created_at)) {
            return back()->with('error', $reason);
        }

        $old = $data->toArray();
        $data->ob = $requ->liquid;
        $data->cb = $requ->handCash;
        $data->lastBalance = $requ->lastBalance;

        if ($data->save()) {
            AuditLogger::log('capital.update', $data, $old, $data->toArray());
            return redirect()->route('cashBook', CurrentEmployee::isSuperAdmin() ? ['cashierId' => $data->employee_id] : [])
                ->with('success', 'হিসাব পরিবর্তন সংরক্ষণ করা হয়েছে।');
        }

        return back()->with('error', 'Sorry! There was an error. Please try later');
    }

    public function debitCredit()
    {
        return view('adminPanel.debitCredit');
    }

    /**
     * আগের দিনের ক্লোজিং থেকে আজকের ওপেনিং প্রস্তাব।
     * EOD Balance → Liquid, EOD Cash → Hand Cash
     */
    private function openingSuggestion(?int $cashierId): ?array
    {
        if (!$cashierId) {
            return null;
        }

        $today = now()->toDateString();

        if (Schema::hasTable('day_closings')) {
            $closing = DayClosing::where('employee_id', $cashierId)
                ->whereDate('close_date', '<', $today)
                ->orderBy('close_date', 'desc')
                ->first();
        } else {
            $closing = null;
        }

        $previous = BankCapital::where('employee_id', $cashierId)
            ->whereDate('created_at', '<', $today)
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$previous) {
            return null;
        }

        $previousDate = $previous->created_at->toDateString();

        // ঐ দিন ক্লোজ করা থাকলে ক্লোজিংয়ের সংরক্ষিত হিসাবই ব্যবহার
        if ($closing && $closing->close_date->toDateString() === $previousDate) {
            return [
                'date' => $previousDate,
                'liquid' => (float) $closing->eod_balance,
                // ক্যাশ গুনে ক্লোজ করা হলে গোনা ক্যাশই পরের দিনের ওপেনিং ক্যাশ
                'handCash' => (float) ($closing->counted_cash ?? $closing->eod_cash),
                'closed' => true,
            ];
        }

        if ($previous->lastBalance === null || $previous->lastBalance === '') {
            return null;
        }

        $credit = (float) DebitCredit::where('employee_id', $cashierId)->where('txnType', 'Credit')
            ->whereDate('created_at', $previousDate)->sum('amount');
        $debit = (float) DebitCredit::where('employee_id', $cashierId)->where('txnType', 'Debit')
            ->whereDate('created_at', $previousDate)->sum('amount');

        $final = (float) $previous->ob + (float) $previous->cb + $credit - $debit;

        return [
            'date' => $previousDate,
            'liquid' => (float) $previous->lastBalance,
            'handCash' => $final - (float) $previous->lastBalance,
            'closed' => false,
        ];
    }
}
