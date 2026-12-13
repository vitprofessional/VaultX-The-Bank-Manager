<?php

namespace App\Http\Controllers;

use App\Models\AccountList;
use App\Models\DpsAccount;
use App\Models\Remittance;
use App\Models\ServiceRequest;
use App\Support\AuditLogger;
use App\Support\BnFormat;
use App\Support\CurrentEmployee;
use App\Support\FormDefaults;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * সেবা আবেদন (গ্রাহকের আবেদন ফর্ম) আর রেমিট্যান্স পেমেন্ট ফর্ম — পূরণ, প্রিন্ট, রেজিস্টার।
 * ফর্ম ভরা ও প্রিন্ট সব রোল পারে; রেজিস্টার, অবস্থা বদল ও CSV শুধু অ্যাডমিন ও ম্যানেজার।
 */
class ServiceDeskController extends Controller
{
    private function ready(): bool
    {
        return Schema::hasTable('service_requests') && Schema::hasTable('remittances');
    }

    private function notReady()
    {
        return redirect()->route('home')->with('error', 'সেবা আবেদনের টেবিল নেই। আগে php artisan migrate চালান।');
    }

    private function isAdmin(): bool
    {
        return !CurrentEmployee::isCashier();
    }

    public function hub()
    {
        if (!$this->ready()) {
            return $this->notReady();
        }
        $admin = $this->isAdmin();
        $kpi = null;
        $recent = collect();
        if ($admin) {
            $today = now()->toDateString();
            $paidToday = Remittance::whereDate('form_date', $today)->whereIn('status', ['printed', 'paid'])->get();
            $hold = Remittance::where('status', 'hold')->get();
            $kpi = [
                'todayRemitSum' => (float) $paidToday->sum('amount'),
                'todayRemitCount' => $paidToday->count(),
                'holdCount' => $hold->count(),
                'holdSum' => (float) $hold->sum('amount'),
                'openService' => ServiceRequest::whereIn('status', ['printed', 'sent'])->count(),
                'sentService' => ServiceRequest::where('status', 'sent')->count(),
                'monthService' => ServiceRequest::whereDate('form_date', '>=', now()->startOfMonth()->toDateString())->whereDate('form_date', '<=', $today)->where('status', '!=', 'cancelled')->count(),
                'monthServiceDone' => ServiceRequest::whereDate('form_date', '>=', now()->startOfMonth()->toDateString())->whereDate('form_date', '<=', $today)->where('status', 'done')->count(),
            ];
            $recent = Remittance::orderByDesc('id')->limit(5)->get()->map(fn ($r) => ['when' => $r->form_date, 'kind' => 'রেমিট্যান্স', 'who' => $r->receiver_name, 'amount' => (float) $r->amount, 'status' => $r->statusLabel(), 'tone' => ['paid' => 'finance', 'hold' => 'warn', 'cancelled' => 'system'][$r->status] ?? 'student'])
                ->concat(ServiceRequest::orderByDesc('id')->limit(5)->get()->map(fn ($s) => ['when' => $s->form_date, 'kind' => 'সেবা আবেদন', 'who' => $s->customer_name . ' · ' . implode(', ', $s->serviceLabels()), 'amount' => null, 'status' => $s->statusLabel(), 'tone' => ['done' => 'finance', 'sent' => 'student', 'cancelled' => 'system'][$s->status] ?? 'student']))
                ->sortByDesc(fn ($x) => $x['when'])->take(6)->values();
        }

        return view('adminPanel.desk.hub', compact('admin', 'kpi', 'recent'));
    }

    /** গ্রাহক খোঁজা (নাম, অ্যাকাউন্ট নম্বর বা মোবাইল) — সাথে তার চলমান ডিপিএস */
    public function accountSearch(Request $request)
    {
        $q = trim((string) $request->query('q'));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }
        $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
        $accounts = AccountList::where(fn ($w) => $w->where('acName', 'like', $like)->orWhere('acNumber', 'like', $like)->orWhere('acMobile', 'like', $like))
            ->orderBy('acName')->limit(12)->get();

        $dps = Schema::hasTable('dps_accounts')
            ? DpsAccount::whereIn('account_list_id', $accounts->pluck('id'))->where('status', 'running')->get()->groupBy('account_list_id')
            : collect();

        return response()->json($accounts->map(fn ($a) => [
            'id' => $a->id,
            'name' => (string) $a->acName,
            'number' => (string) $a->acNumber,
            'numberText' => BnFormat::accountNo($a->acNumber),
            'mobile' => (string) $a->acMobile,
            'dps' => ($dps[$a->id] ?? collect())->map(fn ($d) => [
                'id' => $d->id,
                'text' => BnFormat::accountNo($d->dps_number) . ' — মাসিক ' . BnFormat::taka($d->monthly_amount) . ' · ' . $d->termLabel(),
            ])->values(),
        ])->values());
    }

    /** টাকার কথা (বাংলা ও ইংরেজি) — ফর্মে লাইভ দেখানোর জন্য */
    public function words(Request $request)
    {
        $v = (float) str_replace(',', '', (string) $request->query('amount'));
        if ($v <= 0 || $v > 99999999) {
            return response()->json(['bn' => '—', 'en' => '']);
        }

        return response()->json(['bn' => BnFormat::words($v), 'en' => BnFormat::wordsEn($v)]);
    }

    // ---------- সেবা আবেদন ----------

    public function serviceForm(Request $request)
    {
        if (!$this->ready()) {
            return $this->notReady();
        }
        $accountId = $request->query('account') ?: $request->old('account_list_id');
        $account = $accountId ? AccountList::find($accountId) : null;
        $history = $account ? ServiceRequest::where('account_list_id', $account->id)->orderByDesc('id')->limit(5)->get() : collect();

        return view('adminPanel.desk.service-form', ['account' => $account, 'history' => $history, 'today' => now()->toDateString()]);
    }

    public function serviceStore(Request $request)
    {
        if (!$this->ready()) {
            return $this->notReady();
        }
        $data = $request->validate([
            'account_list_id' => ['required', 'integer', 'exists:account_lists,id'],
            'services' => ['required', 'array', 'min:1'],
            'services.*' => ['in:' . implode(',', array_keys(ServiceRequest::SERVICES))],
            'dps_account_id' => ['nullable', 'integer'],
            'dps_text' => ['nullable', 'string', 'max:120'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['in:' . implode(',', array_keys(ServiceRequest::ATTACHMENTS))],
            'attachment_other' => ['nullable', 'string', 'max:120'],
            'form_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'account_list_id.required' => 'আগে গ্রাহক বেছে নিন।',
            'account_list_id.exists' => 'গ্রাহকটি পাওয়া যায়নি।',
            'services.required' => 'কমপক্ষে একটি সেবায় টিক দিন।',
            'services.min' => 'কমপক্ষে একটি সেবায় টিক দিন।',
            'form_date.required' => 'তারিখ দিন।',
        ]);

        $account = AccountList::findOrFail($data['account_list_id']);
        $services = array_values(array_intersect(array_keys(ServiceRequest::SERVICES), $data['services']));

        $dpsId = null;
        $dpsText = null;
        if (in_array('dps_close', $services, true)) {
            if (filled($data['dps_account_id'] ?? null)) {
                $dps = DpsAccount::where('id', $data['dps_account_id'])->where('account_list_id', $account->id)->first();
                if (!$dps) {
                    return back()->withInput()->withErrors(['dps_account_id' => 'এই গ্রাহকের ডিপিএস তালিকায় এটি নেই।']);
                }
                $dpsId = $dps->id;
                $dpsText = BnFormat::accountNo($dps->dps_number) . ' · মাসিক ' . BnFormat::taka($dps->monthly_amount) . ' · ' . $dps->termLabel();
            } elseif (filled(trim((string) ($data['dps_text'] ?? '')))) {
                $dpsText = trim($data['dps_text']);
            } else {
                return back()->withInput()->withErrors(['dps_text' => 'ডিপিএস/এফডিআর ভাঙানোর জন্য তালিকা থেকে একটি বেছে নিন অথবা হাতে লিখুন।']);
            }
        }

        $row = new ServiceRequest();
        $row->form_date = Carbon::parse($data['form_date'])->toDateString();
        $row->account_list_id = $account->id;
        $row->customer_name = (string) $account->acName;
        $row->account_no = (string) $account->acNumber;
        $row->mobile = (string) $account->acMobile;
        $row->services = $services;
        $row->dps_account_id = $dpsId;
        $row->dps_text = $dpsText;
        $row->attachments = array_values(array_intersect(array_keys(ServiceRequest::ATTACHMENTS), $data['attachments'] ?? []));
        $row->attachment_other = trim((string) ($data['attachment_other'] ?? '')) ?: null;
        $row->note = trim((string) ($data['note'] ?? '')) ?: null;
        $row->status = 'printed';
        $row->employee_id = CurrentEmployee::id();
        $row->save();

        AuditLogger::log('service_request.create', $row, null, $row->toArray());

        return redirect()->route('serviceRequestPrint', ['id' => $row->id, 'auto' => 1]);
    }

    public function servicePrint(Request $request, $id)
    {
        $row = ServiceRequest::find($id);
        if (!$row) {
            return redirect()->route('serviceDesk')->with('error', 'আবেদনটি পাওয়া যায়নি।');
        }

        return view('adminPanel.desk.service-print', ['r' => $row, 'f' => FormDefaults::get(), 'auto' => $request->boolean('auto'), 'admin' => $this->isAdmin()]);
    }

    public function serviceStatus(Request $request, $id)
    {
        $row = ServiceRequest::find($id);
        if (!$row) {
            return back()->with('error', 'আবেদনটি পাওয়া যায়নি।');
        }
        $request->validate(['action' => ['required', 'in:next,cancel']]);
        $old = $row->toArray();

        if ($request->action === 'cancel') {
            if (!$row->isOpen()) {
                return back()->with('error', 'এই আবেদনটি আর বাতিল করা যায় না।');
            }
            $row->status = 'cancelled';
            $row->cancelled_at = now();
            $msg = 'আবেদনটি বাতিল করা হয়েছে।';
        } else {
            $next = $row->nextStatus();
            if (!$next) {
                return back()->with('error', 'এই আবেদনের সব ধাপ শেষ।');
            }
            $row->status = $next;
            $row->{$next . '_at'} = now();
            $msg = '"' . $row->statusLabel() . '" করা হয়েছে।';
        }
        $row->updated_by = CurrentEmployee::id();
        $row->save();
        AuditLogger::log('service_request.status', $row, $old, $row->toArray());

        return back()->with('success', $msg);
    }

    // ---------- রেমিট্যান্স ----------

    public function remitForm()
    {
        if (!$this->ready()) {
            return $this->notReady();
        }

        return view('adminPanel.desk.remit-form', ['today' => now()->toDateString()]);
    }

    public function remitStore(Request $request)
    {
        if (!$this->ready()) {
            return $this->notReady();
        }
        $request->merge(['amount' => str_replace(',', '', (string) $request->amount)]);
        $data = $request->validate([
            'form_date' => ['required', 'date'],
            'receiver_name' => ['required', 'string', 'max:150'],
            'receiver_mobile' => ['nullable', 'string', 'max:30'],
            'receiver_address' => ['nullable', 'string', 'max:255'],
            'receiver_father' => ['nullable', 'string', 'max:150'],
            'id_type' => ['required', 'in:' . implode(',', array_keys(Remittance::ID_TYPES))],
            'id_number' => ['nullable', 'string', 'max:60'],
            'reference_no' => ['nullable', 'string', 'max:60'],
            'sender_name' => ['nullable', 'string', 'max:150'],
            'sender_country' => ['nullable', 'string', 'max:80'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'remarks' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:printed,paid,hold'],
        ], [
            'receiver_name.required' => 'প্রাপকের নাম দিন।',
            'amount.required' => 'টাকার পরিমাণ দিন।',
            'amount.numeric' => 'টাকার পরিমাণে শুধু সংখ্যা দিন।',
            'amount.gt' => 'টাকার পরিমাণ শূন্যের বেশি হতে হবে।',
            'form_date.required' => 'তারিখ দিন।',
        ]);

        $row = new Remittance();
        foreach (['receiver_name', 'receiver_mobile', 'receiver_address', 'receiver_father', 'id_type', 'id_number', 'reference_no', 'sender_name', 'sender_country', 'remarks'] as $k) {
            $row->{$k} = isset($data[$k]) ? (trim((string) $data[$k]) ?: null) : null;
        }
        $row->receiver_name = trim($data['receiver_name']);
        $row->id_type = $data['id_type'];
        $row->form_date = Carbon::parse($data['form_date'])->toDateString();
        $row->amount = round((float) $data['amount'], 2);
        $row->status = $data['status'];
        if ($row->status === 'paid') {
            $row->paid_at = now();
        } elseif ($row->status === 'hold') {
            $row->hold_at = now();
        }
        $row->employee_id = CurrentEmployee::id();
        $row->save();

        AuditLogger::log('remittance.create', $row, null, $this->masked($row->toArray()));

        return redirect()->route('remittancePrint', ['id' => $row->id, 'auto' => 1]);
    }

    public function remitPrint(Request $request, $id)
    {
        $row = Remittance::find($id);
        if (!$row) {
            return redirect()->route('serviceDesk')->with('error', 'রেমিট্যান্স ফর্মটি পাওয়া যায়নি।');
        }

        return view('adminPanel.desk.remit-print', ['r' => $row, 'f' => FormDefaults::get(), 'auto' => $request->boolean('auto'), 'admin' => $this->isAdmin()]);
    }

    public function remitStatus(Request $request, $id)
    {
        $row = Remittance::find($id);
        if (!$row) {
            return back()->with('error', 'রেমিট্যান্সটি পাওয়া যায়নি।');
        }
        $request->validate(['action' => ['required', 'in:paid,hold,cancel']]);
        $old = $this->masked($row->toArray());

        if (!$row->isOpen()) {
            return back()->with('error', 'এই রেমিট্যান্সের অবস্থা আর বদলানো যায় না।');
        }
        if ($request->action === 'paid') {
            $row->status = 'paid';
            $row->paid_at = now();
        } elseif ($request->action === 'hold') {
            if ($row->status === 'hold') {
                return back()->with('error', 'এটি আগে থেকেই হোল্ডে আছে।');
            }
            $row->status = 'hold';
            $row->hold_at = now();
        } else {
            $row->status = 'cancelled';
            $row->cancelled_at = now();
        }
        $row->updated_by = CurrentEmployee::id();
        $row->save();
        AuditLogger::log('remittance.status', $row, $old, $this->masked($row->toArray()));

        return back()->with('success', '"' . $row->statusLabel() . '" করা হয়েছে।');
    }

    // ---------- রেজিস্টার ----------

    private function range(Request $request): array
    {
        $to = $request->filled('to') ? Carbon::parse($request->query('to')) : now();
        $from = $request->filled('from') ? Carbon::parse($request->query('from')) : now()->startOfMonth();
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        return [$from->startOfDay(), $to->endOfDay()];
    }

    private function like(string $q): string
    {
        return '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
    }

    private function remitQuery(Request $request, Carbon $from, Carbon $to)
    {
        $q = Remittance::whereDate('form_date', '>=', $from->toDateString())->whereDate('form_date', '<=', $to->toDateString());
        if (array_key_exists((string) $request->query('status'), Remittance::STATUSES)) {
            $q->where('status', $request->query('status'));
        }
        if (filled($s = trim((string) $request->query('q')))) {
            $like = $this->like($s);
            $isAdmin = $this->isAdmin();
            $q->where(function ($w) use ($like, $isAdmin) {
                $w->where('receiver_name', 'like', $like)->orWhere('receiver_mobile', 'like', $like)->orWhere('sender_name', 'like', $like);
                if ($isAdmin) { // আইডি ও রেফারেন্স দিয়ে খোঁজা শুধু অ্যাডমিন/ম্যানেজার
                    $w->orWhere('reference_no', 'like', $like)->orWhere('id_number', 'like', $like);
                }
            });
        }

        return $q;
    }

    private function serviceQuery(Request $request, Carbon $from, Carbon $to)
    {
        $q = ServiceRequest::whereDate('form_date', '>=', $from->toDateString())->whereDate('form_date', '<=', $to->toDateString());
        if (array_key_exists((string) $request->query('status'), ServiceRequest::STATUSES)) {
            $q->where('status', $request->query('status'));
        }
        if (filled($s = trim((string) $request->query('q')))) {
            $like = $this->like($s);
            $q->where(fn ($w) => $w->where('customer_name', 'like', $like)->orWhere('account_no', 'like', $like)->orWhere('mobile', 'like', $like)->orWhere('dps_text', 'like', $like));
        }

        return $q;
    }

    public function register(Request $request)
    {
        if (!$this->ready()) {
            return $this->notReady();
        }
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date'], 'q' => ['nullable', 'string', 'max:100']]);
        $tab = $request->query('tab') === 'service' ? 'service' : 'remit';
        [$from, $to] = $this->range($request);

        $remits = $tab === 'remit' ? $this->remitQuery($request, $from, $to)->orderByDesc('form_date')->orderByDesc('id')->limit(300)->get() : collect();
        $services = $tab === 'service' ? $this->serviceQuery($request, $from, $to)->orderByDesc('form_date')->orderByDesc('id')->limit(300)->get() : collect();

        $counts = [
            'remit' => Remittance::whereDate('form_date', '>=', $from->toDateString())->whereDate('form_date', '<=', $to->toDateString())->count(),
            'service' => ServiceRequest::whereDate('form_date', '>=', $from->toDateString())->whereDate('form_date', '<=', $to->toDateString())->count(),
        ];

        return view('adminPanel.desk.register', [
            'tab' => $tab, 'from' => $from, 'to' => $to, 'remits' => $remits, 'services' => $services,
            'remitSum' => (float) $remits->where('status', '!=', 'cancelled')->sum('amount'), 'counts' => $counts, 'admin' => $this->isAdmin(),
        ]);
    }

    public function csv(Request $request)
    {
        if (!$this->isAdmin()) {
            abort(403);
        }
        if (!$this->ready()) {
            return $this->notReady();
        }
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date'], 'q' => ['nullable', 'string', 'max:100']]);
        $tab = $request->query('tab') === 'service' ? 'service' : 'remit';
        [$from, $to] = $this->range($request);

        return response()->streamDownload(function () use ($tab, $request, $from, $to) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            if ($tab === 'remit') {
                fputcsv($out, ['তারিখ', 'প্রাপক', 'মোবাইল', 'ঠিকানা', 'পিতা/স্বামী', 'আইডির ধরন', 'আইডি নম্বর', 'রেফারেন্স', 'প্রেরক', 'দেশ', 'টাকা', 'মন্তব্য', 'অবস্থা']);
                foreach ($this->remitQuery($request, $from, $to)->orderBy('form_date')->orderBy('id')->limit(5000)->get() as $r) {
                    fputcsv($out, [$r->form_date->format('Y-m-d'), $this->safe($r->receiver_name), $this->safe($r->receiver_mobile), $this->safe($r->receiver_address), $this->safe($r->receiver_father), $r->idTypeLabel(), $this->safe($r->id_number), $this->safe($r->reference_no), $this->safe($r->sender_name), $this->safe($r->sender_country), $r->amount, $this->safe($r->remarks), $r->statusLabel()]);
                }
            } else {
                fputcsv($out, ['তারিখ', 'গ্রাহক', 'অ্যাকাউন্ট', 'মোবাইল', 'সেবা', 'ডিপিএস/এফডিআর', 'সংযুক্তি', 'অবস্থা']);
                foreach ($this->serviceQuery($request, $from, $to)->orderBy('form_date')->orderBy('id')->limit(5000)->get() as $s) {
                    $att = collect($s->attachments ?? [])->map(fn ($k) => ServiceRequest::ATTACHMENTS[$k] ?? $k)->push($s->attachment_other)->filter()->implode(', ');
                    fputcsv($out, [$s->form_date->format('Y-m-d'), $this->safe($s->customer_name), $this->safe($s->account_no), $this->safe($s->mobile), implode(', ', $s->serviceLabels()), $this->safe($s->dps_text), $this->safe($att), $s->statusLabel()]);
                }
            }
            fclose($out);
        }, ($tab === 'remit' ? 'remittance-' : 'service-requests-') . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function safe(?string $v): string
    {
        $v = (string) $v;

        return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
    }

    /** অডিট লগে আইডি নম্বর ও রেফারেন্স পুরো রাখা হয় না */
    private function masked(array $a): array
    {
        foreach (['id_number', 'reference_no'] as $k) {
            if (!empty($a[$k])) {
                $a[$k] = '***' . mb_substr((string) $a[$k], -3);
            }
        }

        return $a;
    }
}
