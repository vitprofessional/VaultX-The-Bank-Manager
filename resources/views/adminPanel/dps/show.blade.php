@extends('adminPanel.include')
@push('styles')
@include('adminPanel.partials.card-styles')
<style>
    @media print {
        .bm-dps-layout, .bm-dps-layout > .bm-stack:not(.noprint) { display: block !important; gap: 0 !important; }
        .bm-ac-card-panel { border: 0 !important; box-shadow: none !important; background: #fff !important; }
        .bm-ac-card-panel > .bm-panel-body, .bm-ac-stage { padding: 0 !important; background: #fff !important; }
    }
</style>
@endpush
@section('calculasTitle') ডিপিএস — {{ $dps->customer_name }} @endsection
@section('calculasBody')
@php
    use App\Support\BnFormat;
    use App\Models\DpsAccount;
    $today = now()->startOfDay();
    $late = $dps->isRunning() && $dps->maturity_date->lt($today);
    $opener = \App\Models\BankEmployee::find($dps->employee_id);
    $closer = $dps->closed_by ? \App\Models\BankEmployee::find($dps->closed_by) : null;
    $fingerBn = ['1' => 'বৃদ্ধাঙ্গুল', '2' => 'তর্জনী', '3' => 'মধ্যমা', '4' => 'অনামিকা', '5' => 'কনিষ্ঠা'];
    $fingerText = $dps->finger ? ((str_starts_with($dps->finger, 'L') ? 'বাম হাতের ' : 'ডান হাতের ') . ($fingerBn[substr($dps->finger, 1)] ?? '') . ' (' . $dps->finger . ')') : 'দেওয়া হয়নি';
    $isSuper = Session::has('superAdmin');

    $cfg = (!empty($serverData) && $serverData->count() > 0) ? $serverData : null;
    $logoUrl = fn ($file, $fallback) => !empty($file) ? asset('/public/upload/logos/') . '/' . $file : asset('/public/img/') . '/' . $fallback;
    $bankName  = $cfg->bank_name ?? null ?: 'Dutch-Bangla Bank PLC';
    $branch    = $cfg->linked_branch ?? null ?: 'Jhawtala SME/Krishi';
    $branchDist= $cfg->branch_district ?? null ?: 'Cumilla';
    $routingNo = $cfg->routing_number ?? null ?: '090191161';
    $swiftCode = $cfg->swift_code ?? null ?: 'DBBLBDDH';
    $helpline  = $cfg->helpline ?? null ?: '16216';
    $contactNo = $cfg->contact_number ?? null ?: '01836994770';
    $bankLogo  = $logoUrl($cfg->bank_logo ?? null, 'bankLogo.png');
    $agentLogo = $logoUrl($cfg->logo_2 ?? null, 'abLogo.jpg');
    $sideLogo  = $logoUrl($cfg->logo_3 ?? null, 'rocket.jpg');
    $finger = strtoupper((string) $dps->finger);
    $validFinger = (bool) preg_match('/^[LR][1-5]$/', $finger);
    $term = (int) $dps->term_months;
    $termEn = $term % 12 === 0 ? ($term / 12) . ' Years' : $term . ' Months';
@endphp
<div class="bm-page bm-c-result">
    <header class="bm-page-head noprint">
        <span class="bm-head-icon"><i class="fa-solid fa-piggy-bank" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>{{ $dps->customer_name }}</h1>
            <p>ডিপিএস <span class="bm-mono">{{ BnFormat::accountNo($dps->dps_number) }}</span> · <span class="bm-tag bm-c-{{ $dps->statusPalette() }}">{{ $dps->statusLabel() }}</span></p>
        </div>
        <div class="bm-head-actions">
            <button type="button" class="bm-btn bm-btn-primary bm-btn-sm" onclick="window.print()"><i class="fa-solid fa-print" aria-hidden="true"></i> কার্ড প্রিন্ট</button>
            @if($canEdit)
                <a href="{{ route('dpsEdit', ['id' => $dps->id]) }}" class="bm-btn bm-btn-ghost bm-btn-sm"><i class="fa-solid fa-pen" aria-hidden="true"></i> পরিবর্তন</a>
            @endif
            <a href="{{ route('dpsList') }}" class="bm-btn bm-btn-ghost bm-btn-sm"><i class="fa-solid fa-list-check" aria-hidden="true"></i> তালিকা</a>
        </div>
    </header>

    @if(session()->has('success'))
        <div class="alert alert-success mb-0 noprint"><i class="fa-solid fa-circle-check"></i> <span>{{ session()->get('success') }}</span></div>
    @endif
    @if(session()->has('error'))
        <div class="alert alert-danger mb-0 noprint"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ session()->get('error') }}</span></div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger mb-0 noprint"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ $errors->first() }}</span></div>
    @endif
    @if($late)
        <div class="bm-banner bm-c-staff noprint"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><div><strong>মেয়াদ শেষ হয়েছে {{ BnFormat::dayMonth($dps->maturity_date) }}</strong>গ্রাহক টাকা তুলে নিলে নিচের ফর্ম থেকে ডিপিএসটি বন্ধ করুন।</div></div>
    @endif

    <div class="bm-layout bm-layout-main bm-dps-layout">
        <div class="bm-stack">
            <section class="bm-panel bm-ac-card-panel">
                <div class="bm-panel-head bm-c-result">
                    <span class="bm-card-icon"><i class="fa-solid fa-id-card" aria-hidden="true"></i></span>
                    <h2>ডিপিএস কার্ড</h2>
                    <span class="bm-chip">৮৯ মিমি কার্ড</span>
                </div>
                <div class="bm-panel-body">
                    <div class="bm-ac-stage">
                        <div id="printArea">
                            <div class="account-print-wrap">
                                <div class="ac-card">
                                    <div class="ac-top">
                                        <img class="ac-side-logo" src="{{ $agentLogo }}" alt="Agent Banking">
                                        <div class="ac-brand"><img src="{{ $bankLogo }}" alt=""><b>{{ $bankName }}</b></div>
                                        <img class="ac-side-logo" src="{{ $sideLogo }}" alt="">
                                    </div>
                                    <div class="ac-rule"></div>
                                    <div class="ac-meta"><b>Branch:</b> {{ $branch }}, {{ $branchDist }} &nbsp;·&nbsp; <b>Routing:</b> {{ $routingNo }} &nbsp;·&nbsp; <b>SWIFT:</b> {{ $swiftCode }}</div>
                                    <div class="ac-title">DPS DETAILS CARD</div>
                                    <table class="ac-table">
                                        <colgroup><col style="width:19mm"><col style="width:27mm"><col style="width:15mm"><col></colgroup>
                                        <tr><th>Name</th><td class="ac-bn" style="font-weight:700">{{ $dps->customer_name }}</td><th>Monthly</th><td style="font-weight:700">Tk {{ BnFormat::amount($dps->monthly_amount) }}</td></tr>
                                        <tr><th>DPS No.</th><td class="ac-num" style="font-weight:700">{{ BnFormat::accountNo($dps->dps_number) }}</td><th>Term</th><td>{{ $termEn }}</td></tr>
                                        <tr><th>Savings A/C</th><td class="ac-num">{{ $dps->savings_ac_no ? BnFormat::accountNo($dps->savings_ac_no) : '—' }}</td><th>Due Date</th><td>{{ $dps->installment_day ? $dps->installment_day . date('S', mktime(0, 0, 0, 1, $dps->installment_day)) : '—' }}</td></tr>
                                        <tr>
                                            <th>Thumb</th>
                                            <td>
                                                @if($validFinger)
                                                    <span class="ac-fing">
                                                        @foreach([5,4,3,2,1] as $n)<i class="{{ $finger === 'L'.$n ? 'on' : '' }}"></i>@endforeach
                                                        <span class="ac-sep"></span>
                                                        @foreach([1,2,3,4,5] as $n)<i class="{{ $finger === 'R'.$n ? 'on' : '' }}"></i>@endforeach
                                                        <b>{{ $finger }}</b>
                                                    </span>
                                                @else
                                                    <span class="ac-fing"><span class="ac-none">—</span></span>
                                                @endif
                                            </td>
                                            <th>Maturity</th><td>{{ $dps->maturity_date->format('M Y') }}</td>
                                        </tr>
                                    </table>
                                    <div class="ac-foot"><span><b>Outlet:</b> {{ $contactNo }} ({{ $cfg->contact_hours ?? null ?: '9.30AM–5.30PM' }})</span> &nbsp;·&nbsp; <span><b>Helpline:</b> {{ $helpline }} (24/7)</span></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bm-panel-foot">
                    <span class="bm-help mb-0"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> কার্ড প্রিন্ট ঐচ্ছিক। প্রিন্ট সেটিংয়ে "Margins: None" আর "Background graphics" চালু রাখুন।</span>
                </div>
            </section>

            @if($dps->isRunning())
                <section class="bm-panel noprint" id="close">
                    <div class="bm-panel-head bm-c-teacher">
                        <span class="bm-card-icon"><i class="fa-solid fa-flag-checkered" aria-hidden="true"></i></span>
                        <h2>ডিপিএস বন্ধ করা</h2>
                    </div>
                    <form class="bm-panel-body bm-form" method="POST" action="{{ route('dpsClose', ['id' => $dps->id]) }}" data-close-form onsubmit="return confirm('ডিপিএসটি বন্ধ করবেন? বন্ধের পর আর পরিবর্তন করা যাবে না।');">
                        @csrf
                        <fieldset class="bm-choice-group">
                            <legend class="bm-label">কেন বন্ধ হচ্ছে</legend>
                            <div class="bm-choice-grid">
                                @foreach(['matured' => ['মেয়াদপূর্ণ', 'সব কিস্তি জমা, টাকা তোলা হয়েছে', 'fa-flag-checkered', 'teacher'], 'encashed' => ['মেয়াদের আগে ভাঙানো', 'গ্রাহক আগেই তুলে নিয়েছেন', 'fa-scissors', 'result'], 'closed' => ['অন্য কারণে বন্ধ', 'কারণ নিচে লিখুন', 'fa-circle-xmark', 'system']] as $key => [$t, $s, $icon, $pal])
                                    <div class="bm-choice bm-c-{{ $pal }}">
                                        <input type="radio" name="closeStatus" id="cs-{{ $key }}" value="{{ $key }}" @checked(old('closeStatus', $late ? 'matured' : '') === $key) required>
                                        <label for="cs-{{ $key }}"><span class="bm-choice-icon"><i class="fa-solid {{ $icon }}" aria-hidden="true"></i></span><span><strong>{{ $t }}</strong><small>{{ $s }}</small></span></label>
                                    </div>
                                @endforeach
                            </div>
                        </fieldset>
                        <div class="bm-form-row">
                            <div>
                                <label class="bm-label" for="closedOn">বন্ধের তারিখ</label>
                                <input type="date" class="form-control form-control-lg" id="closedOn" name="closedOn" value="{{ old('closedOn', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                            </div>
                            <div>
                                <label class="bm-label" for="payoutAmount">গ্রাহক পেলেন (টাকা) <small>ঐচ্ছিক</small></label>
                                <input type="number" class="form-control form-control-lg bm-mono" id="payoutAmount" name="payoutAmount" value="{{ old('payoutAmount') }}" min="0" step="0.01" placeholder="ব্যাংকের হিসাব অনুযায়ী">
                            </div>
                        </div>
                        <label class="bm-check">
                            <input type="checkbox" name="paidInCash" value="1" @checked(old('paidInCash')) data-cash-toggle>
                            <span><strong>টাকা আউটলেট থেকে নগদে দেওয়া হয়েছে</strong><small>আজকের ক্যাশ বইয়ে খরচ (Debit) হিসেবে এন্ট্রি হবে, যাতে দিনশেষের ক্যাশ মেলে।</small></span>
                        </label>
                        @if($cashiers->isNotEmpty())
                            <div data-cash-only hidden>
                                <label class="bm-label" for="cashierId">কোন ক্যাশিয়ারের ক্যাশ থেকে</label>
                                <select class="form-select form-select-lg" id="cashierId" name="cashierId">
                                    <option value="">— বেছে নিন —</option>
                                    @foreach($cashiers as $c)<option value="{{ $c->id }}" @selected((string) old('cashierId') === (string) $c->id)>{{ $c->name }}</option>@endforeach
                                </select>
                            </div>
                        @endif
                        <div>
                            <label class="bm-label" for="closeNote">নোট <small>"অন্য কারণে বন্ধ" হলে আবশ্যক</small></label>
                            <textarea class="form-control" id="closeNote" name="closeNote" rows="2" maxlength="1000" placeholder="যেমন: ব্যাংকের ভাউচার নম্বর">{{ old('closeNote') }}</textarea>
                        </div>
                        <div class="bm-banner bm-c-result"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><div>বন্ধের পর ডিপিএসটি আর পরিবর্তন করা যাবে না। কাজটা অডিট লগে থাকবে।</div></div>
                        <div><button type="submit" class="bm-btn bm-btn-primary"><i class="fa-solid fa-flag-checkered" aria-hidden="true"></i> ডিপিএস বন্ধ করুন</button></div>
                    </form>
                </section>
            @endif
        </div>

        <aside class="bm-stack noprint">
            <section class="bm-panel">
                <div class="bm-panel-head bm-c-student">
                    <span class="bm-card-icon"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></span>
                    <h2>ডিপিএসের তথ্য</h2>
                </div>
                <div class="bm-panel-body">
                    <dl class="bm-dl">
                        <dt>গ্রাহক</dt><dd>{{ $dps->customer_name }}</dd>
                        <dt>মোবাইল</dt><dd>@if($dps->customer_mobile)<a class="bm-mono bm-tel" href="tel:{{ $dps->customer_mobile }}">{{ $dps->customer_mobile }}</a>@else — @endif</dd>
                        <dt>ডিপিএস নম্বর</dt><dd class="bm-mono">{{ BnFormat::accountNo($dps->dps_number) }}</dd>
                        <dt>সঞ্চয়ী হিসাব</dt><dd class="bm-mono">{{ $dps->savings_ac_no ? BnFormat::accountNo($dps->savings_ac_no) : '—' }}</dd>
                        <dt>মাসিক কিস্তি</dt><dd>{{ BnFormat::taka($dps->monthly_amount) }}</dd>
                        <dt>মেয়াদ</dt><dd>{{ $dps->termLabel() }} · {{ BnFormat::digits($dps->term_months) }} কিস্তি</dd>
                        <dt>মোট জমা দেবেন</dt><dd>{{ BnFormat::taka($dps->totalDeposit()) }}</dd>
                        <dt>খোলার তারিখ</dt><dd>{{ BnFormat::dayMonth($dps->open_date) }}</dd>
                        <dt>প্রথম কিস্তি</dt><dd>{{ BnFormat::monthYear($dps->first_installment_month) }}</dd>
                        <dt>কিস্তির তারিখ</dt><dd>{{ $dps->installment_day ? 'প্রতি মাসের ' . BnFormat::digits($dps->installment_day) . ' তারিখ' : '—' }}</dd>
                        <dt>মেয়াদপূর্তি</dt><dd>{{ BnFormat::dayMonth($dps->maturity_date) }}</dd>
                        <dt>মেয়াদপূর্তিতে পাবেন</dt><dd>{{ $dps->maturity_amount ? BnFormat::taka($dps->maturity_amount) : '—' }}</dd>
                        <dt>আঙুলের ছাপ</dt><dd>{{ $fingerText }}</dd>
                        <dt>নমিনি</dt><dd>{{ $dps->nominee_name ? $dps->nominee_name . ($dps->nominee_relation ? ' (' . $dps->nominee_relation . ')' : '') : '—' }}@if($dps->nominee_mobile)<small class="d-block bm-mono">{{ $dps->nominee_mobile }}</small>@endif</dd>
                        <dt>খুলেছেন</dt><dd>{{ $opener->name ?? '—' }}</dd>
                    </dl>
                </div>
            </section>

            @unless($dps->isRunning())
                <section class="bm-panel">
                    <div class="bm-panel-head bm-c-{{ $dps->statusPalette() }}">
                        <span class="bm-card-icon"><i class="fa-solid {{ DpsAccount::STATUSES[$dps->status][2] ?? 'fa-box-archive' }}" aria-hidden="true"></i></span>
                        <h2>বন্ধের তথ্য</h2>
                    </div>
                    <div class="bm-panel-body">
                        <dl class="bm-dl">
                            <dt>অবস্থা</dt><dd>{{ $dps->statusLabel() }}</dd>
                            <dt>তারিখ</dt><dd>{{ BnFormat::dayMonth($dps->closed_on) }}</dd>
                            <dt>গ্রাহক পেলেন</dt><dd>{{ $dps->payout_amount ? BnFormat::taka($dps->payout_amount) : '—' }}</dd>
                            <dt>ক্যাশ বই</dt><dd>{{ $dps->cash_entry_id ? 'নগদে দেওয়া, খরচ হিসেবে এন্ট্রি আছে' : 'ক্যাশ বইয়ে এন্ট্রি নেই' }}</dd>
                            <dt>নোট</dt><dd>{{ $dps->close_note ?: '—' }}</dd>
                            <dt>বন্ধ করেছেন</dt><dd>{{ $closer->name ?? '—' }}</dd>
                        </dl>
                        @if($isSuper)
                            <form method="POST" action="{{ route('dpsReopen', ['id' => $dps->id]) }}" onsubmit="return confirm('ডিপিএসটি আবার চালু করবেন?{{ $dps->cash_entry_id ? ' ক্যাশ বইয়ের খরচের এন্ট্রিটিও মুছে যাবে।' : '' }}');">
                                @csrf
                                <button type="submit" class="bm-btn bm-btn-ghost bm-btn-sm"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i> ভুল হলে আবার চালু করুন</button>
                            </form>
                        @endif
                    </div>
                </section>
            @endunless

            @if($canEdit && !$dps->cash_entry_id)
                <form method="POST" action="{{ route('dpsDelete', ['id' => $dps->id]) }}" onsubmit="return confirm('{{ $dps->customer_name }}-এর ডিপিএসটি মুছে ফেলবেন? ভুল করে তোলা হলেই মুছুন।');">
                    @csrf
                    <button type="submit" class="bm-btn bm-btn-ghost bm-btn-sm bm-btn-danger-ghost"><i class="fa-solid fa-trash" aria-hidden="true"></i> ভুল করে তোলা হলে মুছুন</button>
                </form>
            @endif
        </aside>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        var t = document.querySelector('[data-cash-toggle]');
        var box = document.querySelector('[data-cash-only]');
        var amt = document.getElementById('payoutAmount');
        if (!t) { return; }
        function sync() {
            if (box) { box.hidden = !t.checked; }
            if (amt) { amt.required = t.checked; }
        }
        t.addEventListener('change', sync);
        sync();
    })();
</script>
@endpush
@endsection
