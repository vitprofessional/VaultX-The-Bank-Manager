<?php

namespace App\Http\Controllers;

use App\Models\AccountList;
use App\Models\BankEmployee;
use App\Support\AuditLogger;
use App\Support\CurrentEmployee;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FrontController extends Controller
{
    private const FINGERS = ['L1', 'L2', 'L3', 'L4', 'L5', 'R1', 'R2', 'R3', 'R4', 'R5'];

    public function accountCreation()
    {
        return view('adminPanel.accountCreation');
    }

    public function aclist()
    {
        return view('adminPanel.accountList');
    }

    private function accountRules(?int $ignoreId = null): array
    {
        return [
            'acName' => ['required', 'string', 'max:255'],
            'acNo' => [
                'required', 'string', 'max:30', 'regex:/^[0-9]+$/',
                Rule::unique('account_lists', 'acNumber')->ignore($ignoreId),
            ],
            'acType' => ['required', 'string', 'max:50'],
            'acMobile' => ['nullable', 'string', 'max:20'],
            'acFinger' => ['nullable', Rule::in(self::FINGERS)],
            'is_legacy' => ['nullable', 'boolean'],
            'opened_on' => ['nullable', 'date', 'before_or_equal:today'],
        ];
    }

    public function saveAccount(Request $requ)
    {
        $requ->validate($this->accountRules(), [
            'acNo.unique' => 'এই অ্যাকাউন্ট নম্বর দিয়ে আগেই একটি অ্যাকাউন্ট খোলা আছে।',
            'acNo.regex' => 'অ্যাকাউন্ট নম্বরে শুধু সংখ্যা দিন।',
        ]);

        $data = new AccountList();
        $data->acName = $requ->acName;
        $data->acNumber = $requ->acNo;
        $data->acType = $requ->acType;
        $data->acMobile = trim((string) $requ->acMobile);
        $data->acFinger = $requ->acFinger;
        $this->applyLegacy($data, $requ);
        $data->employee_id = CurrentEmployee::id();

        if ($data->save()) {
            AuditLogger::log('account.create', $data, null, $data->toArray());
            // সংরক্ষণের পর সরাসরি কার্ড পেজ, যাতে প্রিন্ট করা যায়
            return redirect()->route('acView', ['id' => $data->id])->with('success', 'অ্যাকাউন্ট তৈরি হয়েছে। এখন কার্ডটি প্রিন্ট করে কাস্টমারকে দিতে পারেন।');
        }

        return back()->with('error', 'অ্যাকাউন্ট তৈরি করা যায়নি, আবার চেষ্টা করুন।');
    }

    public function acView($id)
    {
        $acData = AccountList::find($id);
        if (!$acData) {
            return redirect()->route('acList')->with('error', 'অ্যাকাউন্টটি পাওয়া যায়নি।');
        }

        return view('adminPanel.accountGenerate', ['data' => $acData]);
    }

    public function acEdit($id)
    {
        $acData = AccountList::find($id);
        if (!$acData) {
            return redirect()->route('acList')->with('error', 'অ্যাকাউন্টটি পাওয়া যায়নি।');
        }

        if (!$this->canEditAccount($acData)) {
            return back()->with('error', 'এই অ্যাকাউন্ট পরিবর্তনের অনুমতি আপনার নেই।');
        }

        return view('adminPanel.accountUpdate', ['data' => $acData]);
    }

    public function acUpdate(Request $requ)
    {
        $data = AccountList::find($requ->acId);
        if (!$data) {
            return back()->with('error', 'Sorry! no data found');
        }

        if (!$this->canEditAccount($data)) {
            return back()->with('error', 'এই অ্যাকাউন্ট পরিবর্তনের অনুমতি আপনার নেই।');
        }

        $requ->validate($this->accountRules($data->id), [
            'acNo.unique' => 'এই অ্যাকাউন্ট নম্বর অন্য একটি অ্যাকাউন্টে আছে।',
            'acNo.regex' => 'অ্যাকাউন্ট নম্বরে শুধু সংখ্যা দিন।',
        ]);

        $old = $data->toArray();
        $data->acName = $requ->acName;
        $data->acNumber = $requ->acNo;
        $data->acType = $requ->acType;
        $data->acMobile = trim((string) $requ->acMobile);
        $data->acFinger = $requ->acFinger;
        $this->applyLegacy($data, $requ);
        // employee_id (কে খুলেছে) অপরিবর্তিত থাকবে

        if ($data->save()) {
            AuditLogger::log('account.update', $data, $old, $data->toArray());
            return redirect()->route('acView', ['id' => $data->id])->with('success', 'অ্যাকাউন্টের তথ্য পরিবর্তন করা হয়েছে।');
        }

        return back()->with('error', 'অ্যাকাউন্ট পরিবর্তন করা যায়নি, আবার চেষ্টা করুন।');
    }

    public function acDelete($id)
    {
        $acData = AccountList::find($id);
        if (!$acData) {
            return back()->with('error', 'No records found for deleted');
        }

        if (!$this->canEditAccount($acData)) {
            return back()->with('error', 'এই অ্যাকাউন্ট মোছার অনুমতি আপনার নেই।');
        }

        $old = $acData->toArray();
        $acData->delete();
        AuditLogger::log('account.delete', $acData, $old, null);

        return back()->with('success', 'অ্যাকাউন্টটি মুছে ফেলা হয়েছে।');
    }

    /**
     * সুপার অ্যাডমিন সব অ্যাকাউন্ট, অন্যরা শুধু নিজের খোলা অ্যাকাউন্ট এডিট/ডিলিট করতে পারবে।
     */
    /** পুরনো (আগে খোলা) অ্যাকাউন্ট হলে চিহ্নিত করা; আসল খোলার তারিখ ঐচ্ছিক */
    private function applyLegacy(AccountList $data, Request $requ): void
    {
        $data->is_legacy = $requ->boolean('is_legacy');
        $data->opened_on = $data->is_legacy && $requ->filled('opened_on') ? $requ->input('opened_on') : null;
    }

    /** তালিকা থেকে এক ক্লিকে পুরনো/নতুন চিহ্ন বদলানো */
    public function acLegacy($id)
    {
        $data = AccountList::find($id);
        if (!$data) {
            return back()->with('error', 'অ্যাকাউন্ট পাওয়া যায়নি।');
        }
        if (!$this->canEditAccount($data)) {
            return back()->with('error', 'এই অ্যাকাউন্ট পরিবর্তনের অনুমতি আপনার নেই।');
        }

        $old = $data->toArray();
        $data->is_legacy = !$data->is_legacy;
        if (!$data->is_legacy) {
            $data->opened_on = null;
        }
        $data->save();
        AuditLogger::log('account.update', $data, $old, $data->toArray());

        return back()->with('success', $data->is_legacy ? 'পুরনো অ্যাকাউন্ট হিসেবে চিহ্নিত হয়েছে, নতুনের গণনায় আর ধরা হবে না।' : 'নতুন অ্যাকাউন্ট হিসেবে ফেরানো হয়েছে।');
    }

    private function canEditAccount(AccountList $account): bool
    {
        if (CurrentEmployee::isSuperAdmin()) {
            return true;
        }

        return (int) $account->employee_id === (int) CurrentEmployee::id();
    }
}
