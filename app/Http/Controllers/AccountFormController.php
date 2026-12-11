<?php

namespace App\Http\Controllers;

use App\Models\AccountForm;
use App\Models\AccountList;
use App\Support\AuditLogger;
use App\Support\BnFormat;
use App\Support\CurrentEmployee;
use App\Support\FormDefaults;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * অ্যাকাউন্টের ব্যাংক-ফর্ম (এটিএম, চেক বই, ডরমেন্ট) পূরণ, প্রিন্ট আর ফর্ম রেজিস্টার।
 */
class AccountFormController extends Controller
{
    public function hub($id)
    {
        $account = AccountList::find($id);
        if (!$account) {
            return redirect()->route('acList')->with('error', 'অ্যাকাউন্টটি পাওয়া যায়নি।');
        }

        $history = AccountForm::where('account_list_id', $account->id)->orderByDesc('id')->get();
        $lastByType = $history->groupBy('form_type')->map->first();

        return view('adminPanel.forms.hub', compact('account', 'history', 'lastByType'));
    }

    public function fill($id, string $type)
    {
        $account = AccountList::find($id);
        if (!$account) {
            return redirect()->route('acList')->with('error', 'অ্যাকাউন্টটি পাওয়া যায়নি।');
        }

        $f = $this->sheetData($account, $type, array_merge(FormDefaults::get(), [
            'date' => now()->format('d/m/Y'),
            'cardName' => mb_strtoupper(trim((string) $account->acName)),
            'oldCard' => '',
            'reason' => '',
        ]));

        return view('adminPanel.forms.fill', [
            'account' => $account,
            'type' => $type,
            'f' => $f,
            'defaults' => FormDefaults::get(),
        ]);
    }

    public function store(Request $request, $id, string $type)
    {
        $account = AccountList::find($id);
        if (!$account) {
            return redirect()->route('acList')->with('error', 'অ্যাকাউন্টটি পাওয়া যায়নি।');
        }

        $request->merge([
            'cardName' => mb_strtoupper(trim(preg_replace('/\s+/', ' ', (string) $request->cardName))),
            'oldCard' => preg_replace('/\D+/', '', (string) $request->oldCard),
        ]);

        $rules = ['formDate' => ['required', 'date']];
        $messages = [];
        if (str_starts_with($type, 'atm_')) {
            $rules += [
                'branch' => ['required', 'string', 'max:30'],
                'cardName' => ['required', 'string', 'max:22', "regex:/^[A-Z .'\\-]+$/"],
                'oldCard' => ['nullable', 'digits_between:4,16'],
                'reason' => ['nullable', 'string', 'max:60'],
            ];
            $messages = [
                'cardName.regex' => 'কার্ডে ছাপার নাম ইংরেজি অক্ষরে লিখুন।',
                'cardName.max' => 'কার্ডে ছাপার নাম ২২ অক্ষরের মধ্যে রাখুন।',
                'oldCard.digits_between' => 'পুরোনো কার্ডের নম্বরে শুধু সংখ্যা দিন (সর্বোচ্চ ১৬টি)।',
            ];
        } elseif ($type === 'cheque') {
            $rules += [
                'leaves' => ['required', 'integer', 'min:1', 'max:500'],
                'base' => ['required', 'string', 'max:60'],
                'collection' => ['required', 'string', 'max:60'],
            ];
        }
        $request->validate($rules, $messages + ['formDate.required' => 'তারিখ দিন।']);

        $data = $this->sheetData($account, $type, array_merge(FormDefaults::get(), [
            'date' => Carbon::parse($request->formDate)->format('d/m/Y'),
            'branch' => trim((string) $request->branch),
            'cardName' => $request->cardName,
            'oldCard' => $request->oldCard,
            'reason' => trim((string) $request->reason),
            'leaves' => (int) $request->leaves,
            'base' => trim((string) $request->base),
            'collection' => trim((string) $request->collection),
        ]));
        // ফর্মের ধরন অনুযায়ী দরকারি তথ্যই রাখা
        if ($type !== 'atm_replace') {
            $data['oldCard'] = '';
            $data['reason'] = '';
        }

        $form = new AccountForm();
        $form->account_list_id = $account->id;
        $form->form_type = $type;
        $form->form_date = Carbon::parse($request->formDate)->toDateString();
        $form->data = $data;
        $form->status = 'printed';
        $form->employee_id = CurrentEmployee::id();
        $form->save();

        AuditLogger::log('account_form.create', $form, null, $form->toArray());

        return redirect()->route('accountFormPrint', ['form' => $form->id, 'auto' => 1]);
    }

    public function print(Request $request, $form)
    {
        $form = AccountForm::find($form);
        if (!$form) {
            return redirect()->route('accountFormRegister')->with('error', 'ফর্মটি পাওয়া যায়নি।');
        }

        $f = $form->data + ['dateBn' => BnFormat::digits($form->data['date'] ?? '')];

        return view('adminPanel.forms.print', [
            'form' => $form,
            'f' => $f,
            'auto' => $request->boolean('auto'),
        ]);
    }

    public function status(Request $request, $form)
    {
        $form = AccountForm::find($form);
        if (!$form) {
            return back()->with('error', 'ফর্মটি পাওয়া যায়নি।');
        }

        $request->validate(['action' => ['required', 'in:next,cancel']]);
        $old = $form->toArray();

        if ($request->action === 'cancel') {
            if (!$form->isOpen()) {
                return back()->with('error', 'এই ফর্মটি আর বাতিল করা যায় না।');
            }
            $form->status = 'cancelled';
            $form->cancelled_at = now();
            $message = 'ফর্মটি বাতিল করা হয়েছে।';
        } else {
            $next = $form->nextStatus();
            if (!$next) {
                return back()->with('error', 'এই ফর্মের সব ধাপ শেষ।');
            }
            $form->status = $next;
            $form->{$next . '_at'} = now();
            $message = $form->typeLabel() . ': "' . $form->stepLabel($next) . '" করা হয়েছে।';
        }

        $form->updated_by = CurrentEmployee::id();
        $form->save();
        AuditLogger::log('account_form.status', $form, $old, $form->toArray());

        return back()->with('success', $message);
    }

    public function register(Request $request)
    {
        $state = in_array($request->query('state'), ['open', 'tosend', 'waiting', 'done', 'all'], true) ? $request->query('state') : 'open';
        $type = array_key_exists((string) $request->query('type'), AccountForm::TYPES) ? $request->query('type') : null;
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month')) ? $request->query('month') : now()->format('Y-m');
        $start = Carbon::createFromFormat('Y-m-d', $month . '-01')->startOfDay();
        $end = $start->copy()->endOfMonth();

        $monthForms = AccountForm::whereBetween('form_date', [$start->toDateString(), $end->toDateString()])->get();
        $open = AccountForm::whereIn('status', ['printed', 'sent', 'arrived'])->get();

        $query = AccountForm::query()->orderByDesc('form_date')->orderByDesc('id');
        match ($state) {
            'open' => $query->whereIn('status', ['printed', 'sent', 'arrived']),
            'tosend' => $query->where('status', 'printed'),
            'waiting' => $query->where('status', 'arrived'),
            'done' => $query->whereIn('status', ['done', 'cancelled'])->whereBetween('form_date', [$start->toDateString(), $end->toDateString()]),
            'all' => $query->whereBetween('form_date', [$start->toDateString(), $end->toDateString()]),
        };
        if ($type) {
            $query->where('form_type', $type);
        }

        return view('adminPanel.forms.register', [
            'forms' => $query->get(),
            'state' => $state,
            'type' => $type,
            'month' => $month,
            'monthStart' => $start,
            'monthForms' => $monthForms,
            'open' => $open,
        ]);
    }

    /** ফর্মে যা ছাপা হবে */
    private function sheetData(AccountList $account, string $type, array $v): array
    {
        return [
            'kind' => $type === 'atm_replace' ? 'replace' : 'new',
            'name' => trim((string) $account->acName),
            'acno' => (string) $account->acNumber,
            'mobile' => (string) $account->acMobile,
            'date' => $v['date'],
            'dateBn' => BnFormat::digits($v['date']),
            'branch' => $v['branch'],
            'cardName' => (string) ($v['cardName'] ?? ''),
            'oldCard' => (string) ($v['oldCard'] ?? ''),
            'reason' => (string) ($v['reason'] ?? ''),
            'leaves' => (int) ($v['leaves'] ?: 20),
            'base' => $v['base'],
            'collection' => $v['collection'],
            'outlet' => $v['outlet'],
            'location' => $v['location'],
            'outletAc' => $v['outletAc'],
            'seal' => $v['seal'],
            'managerBranch' => $v['managerBranch'],
        ];
    }
}
