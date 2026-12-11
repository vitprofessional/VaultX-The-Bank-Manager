<?php

namespace App\Http\Controllers;

use App\Models\AccountList;
use App\Models\DebitCredit;
use App\Models\DpsAccount;
use App\Support\AuditLogger;
use App\Support\CurrentEmployee;
use App\Support\DayCloseGuard;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * ডিপিএস হিসাব: তালিকা, খোলা, পরিবর্তন, কার্ড, মেয়াদপূর্তি ও বন্ধ।
 * কিস্তি জমার হিসাব ব্যাংক রাখে; এখানে শুধু ডিপিএসের রেকর্ড।
 */
class DpsController extends Controller
{
    private const FINGERS = ['L1', 'L2', 'L3', 'L4', 'L5', 'R1', 'R2', 'R3', 'R4', 'R5'];

    public function index(Request $request)
    {
        $status = $request->query('status');
        $all = DpsAccount::orderBy('id', 'desc')->get();
        $list = array_key_exists((string) $status, DpsAccount::STATUSES) ? $all->where('status', $status) : $all;

        return view('adminPanel.dps.list', [
            'all' => $all,
            'list' => $list,
            'status' => $status,
        ]);
    }

    public function create()
    {
        return view('adminPanel.dps.create', ['accounts' => $this->accountOptions()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $dps = new DpsAccount();
        $this->fill($dps, $data);
        $dps->status = 'running';
        $dps->employee_id = CurrentEmployee::id();
        $dps->save();

        AuditLogger::log('dps.create', $dps, null, $dps->toArray());

        return redirect()->route('dpsShow', ['id' => $dps->id])->with('success', 'ডিপিএস সংরক্ষণ করা হয়েছে। দরকার হলে এখান থেকে কার্ড প্রিন্ট করতে পারেন।');
    }

    public function show($id)
    {
        $dps = DpsAccount::find($id);
        if (!$dps) {
            return redirect()->route('dpsList')->with('error', 'ডিপিএসটি পাওয়া যায়নি।');
        }

        return view('adminPanel.dps.show', [
            'dps' => $dps,
            'canEdit' => $this->canEdit($dps),
            'cashiers' => CurrentEmployee::isSuperAdmin()
                ? \App\Models\BankEmployee::where('profileType', CurrentEmployee::CASHIER)->orderBy('name')->get(['id', 'name'])
                : collect(),
        ]);
    }

    public function edit($id)
    {
        $dps = DpsAccount::find($id);
        if (!$dps) {
            return redirect()->route('dpsList')->with('error', 'ডিপিএসটি পাওয়া যায়নি।');
        }
        if (!$this->canEdit($dps)) {
            return redirect()->route('dpsShow', ['id' => $dps->id])->with('error', 'এই ডিপিএস পরিবর্তনের অনুমতি আপনার নেই।');
        }

        return view('adminPanel.dps.edit', ['dps' => $dps, 'accounts' => $this->accountOptions()]);
    }

    public function update(Request $request)
    {
        $dps = DpsAccount::find($request->dpsId);
        if (!$dps) {
            return redirect()->route('dpsList')->with('error', 'ডিপিএসটি পাওয়া যায়নি।');
        }
        if (!$this->canEdit($dps)) {
            return back()->with('error', 'এই ডিপিএস পরিবর্তনের অনুমতি আপনার নেই।');
        }

        $data = $this->validated($request, $dps->id);
        $old = $dps->toArray();
        $this->fill($dps, $data);
        $dps->save();

        AuditLogger::log('dps.update', $dps, $old, $dps->toArray());

        return redirect()->route('dpsShow', ['id' => $dps->id])->with('success', 'ডিপিএসের তথ্য পরিবর্তন করা হয়েছে।');
    }

    public function close(Request $request, $id)
    {
        $dps = DpsAccount::find($id);
        if (!$dps) {
            return redirect()->route('dpsList')->with('error', 'ডিপিএসটি পাওয়া যায়নি।');
        }
        if (!$dps->isRunning()) {
            return back()->with('error', 'ডিপিএসটি আগেই বন্ধ করা হয়েছে।');
        }

        $request->validate([
            'closeStatus' => ['required', Rule::in(['matured', 'encashed', 'closed'])],
            'closedOn' => ['required', 'date', 'before_or_equal:today'],
            'payoutAmount' => ['nullable', 'numeric', 'gt:0', 'max:999999999999', 'required_if:paidInCash,1'],
            'paidInCash' => ['nullable', 'boolean'],
            'closeNote' => ['nullable', 'string', 'max:1000', 'required_if:closeStatus,closed'],
            'cashierId' => ['nullable', 'integer'],
        ], [
            'closedOn.before_or_equal' => 'ভবিষ্যতের তারিখে বন্ধ করা যাবে না।',
            'payoutAmount.required_if' => 'নগদে দিলে কত টাকা দিলেন তা লিখুন।',
            'payoutAmount.gt' => 'টাকার পরিমাণ শূন্যের বেশি হতে হবে।',
            'closeNote.required_if' => 'অন্য কারণে বন্ধ করলে কারণটা লিখুন।',
        ]);

        $paidInCash = $request->boolean('paidInCash');
        $cashierId = null;
        if ($paidInCash) {
            // নগদে দেওয়া টাকা আজকের ক্যাশ বইয়ে খরচ হিসেবে উঠবে
            $cashierId = CurrentEmployee::resolveCashierId($request->cashierId);
            if (!$cashierId) {
                return back()->withInput()->with('error', CurrentEmployee::isSuperAdmin()
                    ? 'নগদে দিলে কোন ক্যাশিয়ারের ক্যাশ থেকে দেওয়া হলো তা বেছে নিন।'
                    : 'নগদে টাকা দেওয়ার এন্ট্রি শুধু ক্যাশিয়ার বা সুপার অ্যাডমিন দিতে পারবেন।');
            }
            if ($reason = DayCloseGuard::denyReason($cashierId, now())) {
                return back()->withInput()->with('error', $reason);
            }
        }

        $old = $dps->toArray();

        DB::transaction(function () use ($dps, $request, $paidInCash, $cashierId) {
            if ($paidInCash) {
                $entry = new DebitCredit();
                $entry->amount = $request->payoutAmount;
                $entry->txnType = 'Debit';
                $entry->details = 'ডিপিএসের টাকা প্রদান — ' . $dps->customer_name . ' (ডিপিএস ' . $dps->dps_number . ')';
                $entry->employee_id = $cashierId;
                $entry->save();
                AuditLogger::log('debit_credit.create', $entry, null, $entry->toArray());
                $dps->cash_entry_id = $entry->id;
            }

            $dps->status = $request->closeStatus;
            $dps->closed_on = $request->closedOn;
            $dps->payout_amount = $request->filled('payoutAmount') ? $request->payoutAmount : null;
            $dps->close_note = $request->closeNote;
            $dps->closed_by = CurrentEmployee::id();
            $dps->save();
        });

        AuditLogger::log('dps.close', $dps, $old, $dps->toArray());

        return redirect()->route('dpsShow', ['id' => $dps->id])->with('success', 'ডিপিএস বন্ধ করা হয়েছে' . ($paidInCash ? ', আর ক্যাশ বইয়ে খরচের এন্ট্রি হয়েছে।' : '।'));
    }

    /**
     * ভুল করে বন্ধ হলে আবার চালু (শুধু সুপার অ্যাডমিন)। নগদের এন্ট্রি থাকলে সেটাও মুছে যায়।
     */
    public function reopen($id)
    {
        if (!CurrentEmployee::isSuperAdmin()) {
            return back()->with('error', 'শুধু সুপার অ্যাডমিন বন্ধ ডিপিএস আবার চালু করতে পারবেন।');
        }

        $dps = DpsAccount::find($id);
        if (!$dps || $dps->isRunning()) {
            return back()->with('error', 'ডিপিএসটি বন্ধ অবস্থায় নেই।');
        }

        $entry = $dps->cash_entry_id ? DebitCredit::find($dps->cash_entry_id) : null;
        if ($entry && ($reason = DayCloseGuard::denyReason($entry->employee_id, $entry->created_at))) {
            return back()->with('error', 'নগদ প্রদানের এন্ট্রিটি বদলানো যাচ্ছে না: ' . $reason);
        }

        $old = $dps->toArray();
        DB::transaction(function () use ($dps, $entry) {
            if ($entry) {
                $entryOld = $entry->toArray();
                $entry->delete();
                AuditLogger::log('debit_credit.delete', $entry, $entryOld, null);
            }
            $dps->status = 'running';
            $dps->closed_on = null;
            $dps->payout_amount = null;
            $dps->close_note = null;
            $dps->cash_entry_id = null;
            $dps->closed_by = null;
            $dps->save();
        });

        AuditLogger::log('dps.reopen', $dps, $old, $dps->toArray());

        return back()->with('success', 'ডিপিএস আবার চালু করা হয়েছে' . ($entry ? ', আর ক্যাশ বইয়ের এন্ট্রিটি মুছে গেছে।' : '।'));
    }

    public function destroy($id)
    {
        $dps = DpsAccount::find($id);
        if (!$dps) {
            return back()->with('error', 'ডিপিএসটি পাওয়া যায়নি।');
        }
        if (!$this->canEdit($dps)) {
            return back()->with('error', 'এই ডিপিএস মোছার অনুমতি আপনার নেই।');
        }
        if ($dps->cash_entry_id) {
            return back()->with('error', 'এই ডিপিএসের সাথে ক্যাশ বইয়ের এন্ট্রি আছে। আগে সুপার অ্যাডমিন দিয়ে আবার চালু করুন, তারপর মুছুন।');
        }

        $old = $dps->toArray();
        $dps->delete();
        AuditLogger::log('dps.delete', $dps, $old, null);

        return redirect()->route('dpsList')->with('success', 'ডিপিএসটি মুছে ফেলা হয়েছে।');
    }

    public function maturity(Request $request)
    {
        $tab = in_array($request->query('tab'), ['upcoming', 'overdue', 'closed'], true) ? $request->query('tab') : 'upcoming';
        $today = now()->startOfDay();

        $running = DpsAccount::where('status', 'running')->orderBy('maturity_date')->get();
        $upcoming = $running->filter(fn ($d) => $d->maturity_date->gte($today) && $d->maturity_date->lte($today->copy()->addMonthsNoOverflow(3)));
        $overdue = $running->filter(fn ($d) => $d->maturity_date->lt($today));
        $closed = DpsAccount::where('status', '!=', 'running')->orderByDesc('closed_on')->orderByDesc('id')->get();

        return view('adminPanel.dps.maturity', compact('tab', 'upcoming', 'overdue', 'closed'));
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $clean = fn ($v) => ($v = str_replace([',', ' '], '', (string) $v)) === '' ? null : $v;
        $request->merge([
            'dpsNumber' => $clean($request->dpsNumber),
            'savingsAcNo' => $clean($request->savingsAcNo),
            'monthlyAmount' => $clean($request->monthlyAmount),
            'maturityAmount' => $clean($request->maturityAmount),
        ]);

        return $request->validate([
            'accountListId' => ['nullable', 'integer', 'exists:account_lists,id'],
            'customerName' => ['required', 'string', 'max:255'],
            'customerMobile' => ['nullable', 'string', 'max:20'],
            'savingsAcNo' => ['nullable', 'string', 'max:30', 'regex:/^[0-9]+$/'],
            'dpsNumber' => ['required', 'string', 'max:30', 'regex:/^[0-9]+$/', Rule::unique('dps_accounts', 'dps_number')->ignore($ignoreId)],
            'monthlyAmount' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'termMonths' => ['required', 'integer', 'min:1', 'max:360'],
            'openDate' => ['required', 'date', 'before_or_equal:today'],
            'firstMonth' => ['required', 'date_format:Y-m'],
            'installmentDay' => ['nullable', 'integer', 'min:1', 'max:31'],
            'maturityAmount' => ['nullable', 'numeric', 'gt:0', 'max:999999999999'],
            'finger' => ['nullable', Rule::in(self::FINGERS)],
            'nomineeName' => ['nullable', 'string', 'max:255'],
            'nomineeRelation' => ['nullable', 'string', 'max:60'],
            'nomineeMobile' => ['nullable', 'string', 'max:20'],
        ], [
            'dpsNumber.unique' => 'এই ডিপিএস নম্বর দিয়ে আগেই একটি ডিপিএস আছে।',
            'dpsNumber.regex' => 'ডিপিএস নম্বরে শুধু সংখ্যা দিন।',
            'savingsAcNo.regex' => 'সঞ্চয়ী হিসাব নম্বরে শুধু সংখ্যা দিন।',
            'monthlyAmount.gt' => 'মাসিক কিস্তি শূন্যের বেশি হতে হবে।',
            'openDate.before_or_equal' => 'খোলার তারিখ ভবিষ্যতের হতে পারে না।',
            'firstMonth.date_format' => 'প্রথম কিস্তির মাস বাছাই করুন।',
        ]);
    }

    private function fill(DpsAccount $dps, array $data): void
    {
        $first = Carbon::createFromFormat('Y-m-d', $data['firstMonth'] . '-01')->startOfDay();
        $day = isset($data['installmentDay']) && $data['installmentDay'] !== null ? (int) $data['installmentDay'] : null;

        $dps->account_list_id = $data['accountListId'] ?? null;
        $dps->customer_name = trim($data['customerName']);
        $dps->customer_mobile = isset($data['customerMobile']) ? trim((string) $data['customerMobile']) ?: null : null;
        $dps->savings_ac_no = $data['savingsAcNo'] ?? null;
        $dps->dps_number = $data['dpsNumber'];
        $dps->monthly_amount = $data['monthlyAmount'];
        $dps->term_months = (int) $data['termMonths'];
        $dps->open_date = $data['openDate'];
        $dps->first_installment_month = $first;
        $dps->installment_day = $day;
        $dps->maturity_date = DpsAccount::computeMaturity($first, (int) $data['termMonths'], $day);
        $dps->maturity_amount = ($data['maturityAmount'] ?? '') !== '' ? $data['maturityAmount'] : null;
        $dps->finger = $data['finger'] ?? null;
        $dps->nominee_name = $data['nomineeName'] ?? null;
        $dps->nominee_relation = $data['nomineeRelation'] ?? null;
        $dps->nominee_mobile = $data['nomineeMobile'] ?? null;
    }

    private function canEdit(DpsAccount $dps): bool
    {
        if (CurrentEmployee::isSuperAdmin()) {
            return true;
        }

        return $dps->isRunning() && (int) $dps->employee_id === (int) CurrentEmployee::id();
    }

    private function accountOptions()
    {
        return AccountList::orderBy('acName')->get(['id', 'acName', 'acNumber', 'acMobile', 'acFinger', 'acType']);
    }
}
