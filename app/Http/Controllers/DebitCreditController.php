<?php

namespace App\Http\Controllers;

use App\Models\DebitCredit;
use App\Support\AuditLogger;
use App\Support\CurrentEmployee;
use App\Support\DayCloseGuard;
use Illuminate\Http\Request;

class DebitCreditController extends Controller
{
    public function saveDebitCredit(Request $requ)
    {
        $requ->validate([
            'dcId' => ['nullable', 'integer'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'txnType' => ['required', 'in:Debit,Credit'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [
            'amount.gt' => 'টাকার পরিমাণ শূন্যের বেশি হতে হবে।',
        ]);

        if (!empty($requ->dcId)) {
            $data = DebitCredit::find($requ->dcId);
            if (!$data) {
                return back()->with('error', 'Sorry! No data found with your query');
            }
            if (!CurrentEmployee::canTouchCashierRecord($data->employee_id)) {
                return back()->with('error', 'এই লেনদেন এডিট করার অনুমতি আপনার নেই।');
            }
            if ($reason = DayCloseGuard::denyReason($data->employee_id, $data->created_at)) {
                return back()->with('error', $reason);
            }
            $old = $data->toArray();
            $cashierId = $data->employee_id;
        } else {
            $cashierId = CurrentEmployee::resolveCashierId($requ->employeeId);
            if (!$cashierId) {
                return back()->with('error', 'শুধু ক্যাশিয়ার বা সুপার অ্যাডমিন (ক্যাশিয়ার বেছে নিয়ে) লেনদেন এন্ট্রি দিতে পারবেন।');
            }
            if ($reason = DayCloseGuard::denyReason($cashierId, now())) {
                return back()->with('error', $reason);
            }
            $data = new DebitCredit();
            $old = null;
        }

        $data->amount = $requ->amount;
        $data->details = $requ->note;
        $data->txnType = $requ->txnType;
        $data->employee_id = $cashierId;

        if ($data->save()) {
            AuditLogger::log($old ? 'debit_credit.update' : 'debit_credit.create', $data, $old, $data->toArray());

            return redirect()->route('debitCredit', CurrentEmployee::isSuperAdmin() ? ['cashierId' => $cashierId] : [])
                ->with('success', 'লেনদেন সংরক্ষণ করা হয়েছে।');
        }

        return back()->with('error', 'লেনদেন সংরক্ষণ করা যায়নি, আবার চেষ্টা করুন।');
    }

    public function editDCdata($id)
    {
        $data = DebitCredit::find($id);
        if (!$data) {
            return back()->with('error', 'Sorry! No data found with your query');
        }

        if (!CurrentEmployee::canTouchCashierRecord($data->employee_id)) {
            return redirect()->route('debitCredit')->with('error', 'এই লেনদেন এডিট করার অনুমতি আপনার নেই।');
        }

        if ($reason = DayCloseGuard::denyReason($data->employee_id, $data->created_at)) {
            return redirect()->route('debitCredit')->with('error', $reason);
        }

        return view('adminPanel.debitCredit', ['data' => $data]);
    }

    public function delDCdata($id)
    {
        $data = DebitCredit::find($id);
        if (!$data) {
            return back()->with('error', 'Sorry! Data deletion failed');
        }

        if (!CurrentEmployee::canTouchCashierRecord($data->employee_id)) {
            return back()->with('error', 'এই লেনদেন মোছার অনুমতি আপনার নেই।');
        }

        if ($reason = DayCloseGuard::denyReason($data->employee_id, $data->created_at)) {
            return back()->with('error', $reason);
        }

        $old = $data->toArray();
        $data->delete();
        AuditLogger::log('debit_credit.delete', $data, $old, null);

        return back()->with('success', 'লেনদেনটি মুছে ফেলা হয়েছে।');
    }
}
