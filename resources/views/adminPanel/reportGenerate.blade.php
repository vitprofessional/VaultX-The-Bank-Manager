@extends('adminPanel.include')
@section('calculasTitle') রিপোর্ট ও দিন ক্লোজ @endsection
@push('styles')
<style>
    /* রিপোর্ট শিট — স্ক্রিন ও প্রিন্ট দুটোতেই পরিষ্কার */
    .bm-report-sheet { background: #fff; border: 1px solid var(--bm-line); border-radius: 18px; padding: 24px; }
    .bm-report-top { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px; padding-bottom: 16px; margin-bottom: 18px; border-bottom: 2px solid var(--bm-ink); }
    .bm-report-top h2 { margin: 0 0 4px; font-size: 20px; font-weight: 800; color: var(--bm-ink); }
    .bm-report-top p { margin: 0; font-size: 13px; color: var(--bm-copy); }
    .bm-report-meta { text-align: right; font-size: 14px; color: var(--bm-ink); }
    .bm-report-meta strong { display: block; font-size: 16px; }
    .bm-report-lists { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; align-items: start; }
    .bm-report-final { margin-top: 24px; padding-top: 18px; border-top: 1px dashed #CFD8E1; }
    .bm-final-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; align-items: start; }
    .bm-rt caption { caption-side: top; padding: 0 2px 6px; font-size: 13px; font-weight: 700; color: var(--bm-copy); text-align: left; }
    .bm-rt .bm-desc { overflow-wrap: anywhere; }
    .bm-report-block h3 small { font-size: 12px; font-weight: 500; color: var(--bm-copy); }
    .bm-report-block h3 { display: flex; align-items: center; gap: 8px; margin: 0 0 10px; font-size: 15px; font-weight: 700; }
    .bm-rt { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 14px; border: 1px solid var(--bm-line); border-radius: 12px; overflow: hidden; }
    .bm-rt th, .bm-rt td { padding: 9px 12px; border-bottom: 1px solid #EEF1F5; text-align: left; }
    .bm-rt thead th { background: #F7F9FC; color: var(--bm-copy); font-size: 12px; font-weight: 700; }
    .bm-rt tbody tr:last-child td, .bm-rt tbody tr:last-child th { border-bottom: 0; }
    .bm-rt tfoot td, .bm-rt tfoot th { border-top: 2px solid var(--bm-ink); border-bottom: 0; font-weight: 800; background: #F7F9FC; }
    .bm-rt .bm-num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .bm-rt .bm-sl { width: 44px; color: var(--bm-copy); }
    .bm-rt-summary th { font-weight: 500; color: var(--bm-copy); }
    .bm-rt-summary .bm-rt-strong th, .bm-rt-summary .bm-rt-strong td { font-weight: 800; color: var(--bm-ink); background: #F7F9FC; }
    .bm-report-sign { display: none; }
    .bm-kpis-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .bm-rt-summary .bm-rt-capital th, .bm-rt-summary .bm-rt-capital td { background: #EAE9FD; color: #3730A3; font-size: 16px; }
    .bm-report-note { margin: 8px 2px 0; font-size: 12px; color: var(--bm-copy); }
    .bm-diff { display: inline-flex; align-items: center; gap: 6px; margin-top: 2px; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; }
    .bm-diff-short { background: #FEE2E2; color: #B91C1C; }
    .bm-diff-over { background: #FEF3C7; color: #92400E; }
    .bm-diff-ok { background: #DCFCE7; color: #15803D; }
    .bm-rt-summary .bm-rt-short th, .bm-rt-summary .bm-rt-short td { background: #FEF2F2; color: #B91C1C; font-weight: 700; }
    .bm-rt-summary .bm-rt-over th, .bm-rt-summary .bm-rt-over td { background: #FFFBEB; color: #92400E; font-weight: 700; }
    .bm-close-grid { display: grid; grid-template-columns: minmax(200px, 1fr) minmax(260px, 1.4fr) minmax(260px, 1.4fr); gap: 18px 20px; align-items: start; }
    .bm-count-expected { padding: 16px; border-radius: 14px; background: #F7F9FC; border: 1px solid var(--bm-line); display: flex; flex-direction: column; gap: 4px; }
    .bm-count-expected span { font-size: 13px; font-weight: 600; color: var(--bm-copy); }
    .bm-count-expected strong { font-size: 26px; font-weight: 800; color: var(--bm-ink); font-variant-numeric: tabular-nums; }
    .bm-count-expected small { font-size: 12px; color: var(--bm-copy); }
    .bm-count-result { margin: 8px 0 0; padding: 8px 12px; border-radius: 10px; background: #F7F9FC; font-size: 14px; font-weight: 600; color: var(--bm-copy); }
    .bm-count-result.is-ok { background: #DCFCE7; color: #15803D; }
    .bm-count-result.is-short { background: #FEE2E2; color: #B91C1C; }
    .bm-count-result.is-over { background: #FEF3C7; color: #92400E; }
    .bm-close-actions { grid-column: 1 / -1; display: flex; flex-wrap: wrap; align-items: center; gap: 14px; padding-top: 14px; border-top: 1px solid var(--bm-line); }
    .bm-close-actions p { margin: 0; font-size: 13px; color: var(--bm-copy); }
    @media (max-width: 1100px) { .bm-close-grid { grid-template-columns: minmax(0, 1fr); } }
    @media (max-width: 900px) { .bm-kpis-3 { grid-template-columns: minmax(0, 1fr); } }
    .bm-filter { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px; }
    .bm-filter > div { flex: 1 1 200px; }
    .bm-filter .form-control, .bm-filter .form-select { min-height: 48px; }
    .bm-close-form { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .bm-close-form input[type=text] { min-height: 44px; min-width: 220px; border: 1px solid #D5DCE6; border-radius: 10px; padding: 0 12px; font: inherit; }
    @media (max-width: 900px) { .bm-report-lists, .bm-final-grid { grid-template-columns: minmax(0, 1fr); } }

    @media print {
        @page { size: A4; margin: 12mm; }
        body.bm-modern { background: #fff !important; }
        .bm-modern .bm-main { padding: 0 !important; }
        .bm-report-sheet { border: 0; border-radius: 0; padding: 0; }
        .bm-report-lists, .bm-final-grid { grid-template-columns: 1fr 1fr; gap: 14px; }
        .bm-report-final { margin-top: 14px; padding-top: 10px; break-inside: avoid; }
        .bm-rt tr { break-inside: avoid; }
        .bm-rt-summary .bm-rt-capital th, .bm-rt-summary .bm-rt-capital td, .bm-rt-summary .bm-rt-short th, .bm-rt-summary .bm-rt-short td, .bm-rt-summary .bm-rt-over th, .bm-rt-summary .bm-rt-over td { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .bm-rt { font-size: 12px; border-radius: 0; }
        .bm-rt th, .bm-rt td { padding: 5px 8px; }
        .bm-report-note { font-size: 10px; }
        .bm-rt thead th, .bm-rt tfoot td, .bm-rt tfoot th, .bm-rt-summary .bm-rt-strong th, .bm-rt-summary .bm-rt-strong td { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .bm-report-sign { display: flex; justify-content: space-between; margin-top: 48px; font-size: 13px; }
        .bm-report-sign span { border-top: 1px solid #111; padding-top: 4px; min-width: 160px; text-align: center; }
    }
</style>
@endpush
@section('calculasBody')
@php
    $amount = fn ($v) => \App\Support\BnFormat::amount($v);
    $bn = fn ($v) => \App\Support\BnFormat::digits($v);
    $hasReport = isset($reportDate);
    $reportCarbon = $hasReport ? \Carbon\Carbon::parse($reportDate) : now();
    $isSuper = Session::has('superAdmin');
    $cashiers = $isSuper ? \App\Models\BankEmployee::where('profileType', 4)->orderBy('name')->get(['id', 'name']) : collect();
    $selectedCashierId = old('employeeId', $reportCashierId ?? request()->get('cashierId', optional($cashiers->first())->id));
@endphp

<div class="bm-page bm-c-result">
    {{-- পেজের মাথা --}}
    <header class="bm-page-head noprint">
        <span class="bm-head-icon"><i class="fa-solid fa-file-invoice" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>রিপোর্ট ও দিন ক্লোজ</h1>
            <p>যেকোনো তারিখের হিসাব দেখুন, প্রিন্ট করুন, আর দিন শেষে হিসাব ক্লোজ করে লক করুন।</p>
        </div>
        @if($hasReport)
            <div class="bm-head-actions">
                <button type="button" class="bm-btn bm-btn-ghost bm-btn-sm" onclick="window.print()"><i class="fa-solid fa-print" aria-hidden="true"></i> প্রিন্ট</button>
            </div>
        @endif
    </header>

    @if(session()->has('success'))
        <div class="alert alert-success mb-0 noprint"><i class="fa-solid fa-circle-check"></i> <span>{{ session()->get('success') }}</span></div>
    @endif
    @if(session()->has('error'))
        <div class="alert alert-danger mb-0 noprint"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ session()->get('error') }}</span></div>
    @endif

    {{-- ===== খোঁজার ফর্ম ===== --}}
    <section class="bm-panel noprint">
        <form class="bm-panel-body bm-filter" method="POST" action="{{ route('getData') }}">
            @csrf
            @if($isSuper)
                <div>
                    <label for="employeeId" class="bm-label">ক্যাশিয়ার <small>Cashier</small></label>
                    <select id="employeeId" name="employeeId" class="form-select" required>
                        <option value="">ক্যাশিয়ার বাছাই করুন</option>
                        @foreach($cashiers as $cashier)
                            <option value="{{ $cashier->id }}" @selected((int) $selectedCashierId === (int) $cashier->id)>{{ $cashier->name }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <input type="hidden" name="employeeId" value="{{ $employee_id }}">
            @endif
            <div>
                <label for="reportDate" class="bm-label">তারিখ <small>Date</small></label>
                <input type="date" class="form-control" name="reportDate" id="reportDate" value="{{ old('reportDate', $reportDate ?? date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" required>
            </div>
            <div style="flex: 0 0 auto">
                <button type="submit" class="bm-btn bm-btn-primary"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> রিপোর্ট দেখুন</button>
            </div>
            @if($hasReport)
                <div style="flex: 0 0 auto" class="d-flex gap-2">
                    @php $qCashier = $isSuper ? ['cashierId' => $reportCashierId] : []; @endphp
                    <a class="bm-btn bm-btn-ghost" href="{{ route('generateReport', $qCashier + ['date' => $reportCarbon->copy()->subDay()->toDateString()]) }}" aria-label="আগের দিন"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></a>
                    <a class="bm-btn bm-btn-ghost" href="{{ route('generateReport', $qCashier + ['date' => now()->toDateString()]) }}">আজ</a>
                    @if($reportCarbon->lt(now()->startOfDay()))
                        <a class="bm-btn bm-btn-ghost" href="{{ route('generateReport', $qCashier + ['date' => $reportCarbon->copy()->addDay()->toDateString()]) }}" aria-label="পরের দিন"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
                    @endif
                </div>
            @endif
        </form>
    </section>

    @if($hasReport)
        @php
            $hasCapital = isset($data) && $data;
            $liquid = $hasCapital ? (float) $data->ob : 0;
            $handCash = $hasCapital ? (float) $data->cb : 0;
            $hasEod = $hasCapital && $data->lastBalance !== null && $data->lastBalance !== '';
            $lastBalance = $hasEod ? (float) $data->lastBalance : null;
            $creditTotal = (float) ($creditTotal ?? 0);
            $debitTotal = (float) ($debitTotal ?? 0);
            $totalCalc = $liquid + $handCash + $creditTotal;
            $finalCalc = $totalCalc - $debitTotal;
            $eodCash = $hasEod ? $finalCalc - $lastBalance : null;
            $isToday = $reportCarbon->isToday();
            // ক্লোজের সময় গুনে পাওয়া ক্যাশ (পুরনো ক্লোজিংয়ে থাকে না)
            $hasCount = !empty($closing) && $closing->counted_cash !== null;
            $countedCash = $hasCount ? (float) $closing->counted_cash : null;
            $cashDiff = $hasCount ? (float) $closing->cash_difference : 0.0;
            $isShort = $hasCount && $cashDiff <= -0.01;
            $isOver = $hasCount && $cashDiff >= 0.01;
        @endphp

        {{-- ===== দিনের অবস্থা ও ক্লোজ ===== --}}
        @if(!empty($closing))
            <div class="bm-banner bm-c-finance noprint">
                <i class="fa-solid fa-lock" aria-hidden="true"></i>
                <div>
                    <strong>দিনটি ক্লোজ করা হয়েছে</strong>
                    {{ optional($closing->closer)->name ?? '—' }} ক্লোজ করেছেন, {{ \App\Support\BnFormat::date($closing->created_at) }} {{ $closing->created_at->format('h:i A') }}। এই দিনের কোনো এন্ট্রি আর বদলানো যাবে না।
                    @if($hasCount)
                        <div class="mt-1">
                            @if($isShort)
                                <span class="bm-diff bm-diff-short"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> ক্যাশ ৳ {{ $amount(abs($cashDiff)) }} কম (শর্ট)</span>
                            @elseif($isOver)
                                <span class="bm-diff bm-diff-over"><i class="fa-solid fa-circle-plus" aria-hidden="true"></i> ক্যাশ ৳ {{ $amount($cashDiff) }} বেশি (ওভার)</span>
                            @else
                                <span class="bm-diff bm-diff-ok"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> গোনা ক্যাশ হিসাবের সাথে মিলেছে</span>
                            @endif
                        </div>
                    @endif
                </div>
                @if($isSuper)
                    <form method="POST" action="{{ route('dayReopen') }}" class="bm-banner-actions bm-close-form" onsubmit="return confirm('দিনটি রিওপেন করবেন? এরপর এই দিনের এন্ট্রি বদলানো যাবে।');">
                        @csrf
                        <input type="hidden" name="employeeId" value="{{ $reportCashierId }}">
                        <input type="hidden" name="closeDate" value="{{ $reportDate }}">
                        <label for="reopenReason" class="visually-hidden">রিওপেনের কারণ</label>
                        <input type="text" id="reopenReason" name="reason" placeholder="রিওপেনের কারণ লিখুন" required maxlength="500">
                        <button type="submit" class="bm-btn bm-btn-ghost bm-btn-sm"><i class="fa-solid fa-lock-open" aria-hidden="true"></i> রিওপেন</button>
                    </form>
                @endif
            </div>
        @elseif(!$hasCapital)
            <div class="bm-banner bm-c-system noprint">
                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                <div><strong>এই দিনের ওপেনিং হিসাব পাওয়া যায়নি</strong>ওপেনিং ছাড়া দিন ক্লোজ করা যায় না। @if($debit->isNotEmpty() || $credit->isNotEmpty()) তবে এই দিনের লেনদেনগুলো নিচে দেখানো হলো। @endif</div>
            </div>
        @elseif(!$hasEod)
            <div class="bm-banner bm-c-result noprint">
                <i class="fa-solid fa-scale-balanced" aria-hidden="true"></i>
                <div><strong>দিন ক্লোজের আগে EOD ব্যালেন্স দিন</strong>দিন শেষের লিকুইড ব্যালেন্স (EOD) দিলে EOD ক্যাশ হিসাব হবে, তারপর দিনটি ক্লোজ করা যাবে।</div>
                @if(!empty($canClose))
                    <div class="bm-banner-actions">
                        <a class="bm-btn bm-btn-primary bm-btn-sm" href="{{ route('editCalculas', ['id' => $data->id]) }}"><i class="fa-solid fa-pen" aria-hidden="true"></i> EOD ব্যালেন্স দিন</a>
                    </div>
                @endif
            </div>
        @else
            <section class="bm-panel bm-close-panel noprint" aria-labelledby="closeTitle">
                <div class="bm-panel-head bm-c-attendance">
                    <span class="bm-card-icon"><i class="fa-solid fa-lock-open" aria-hidden="true"></i></span>
                    <h2 id="closeTitle">দিন ক্লোজ — ক্যাশ গুনে মিলিয়ে নিন</h2>
                </div>
                @if(!empty($canClose))
                    <form method="POST" action="{{ route('dayClose') }}" class="bm-panel-body bm-close-grid" data-bm-count data-expected="{{ round($eodCash, 2) }}"
                          onsubmit="return confirm('দিনের হিসাব ক্লোজ করবেন? ক্লোজের পর এই দিনের কোনো এন্ট্রি আর বদলানো যাবে না।');">
                        @csrf
                        <input type="hidden" name="employeeId" value="{{ $reportCashierId }}">
                        <input type="hidden" name="closeDate" value="{{ $reportDate }}">

                        <div class="bm-count-expected">
                            <span>হিসাব অনুযায়ী ক্যাশ</span>
                            <strong>৳ {{ $amount($eodCash) }}</strong>
                            <small>মোট মূলধন − ক্লোজিং ব্যালেন্স</small>
                        </div>

                        <div>
                            <label class="bm-label" for="countedCash">গুনে পাওয়া ক্যাশ <small>ড্রয়ার/ভল্টের সব নোট গুনে লিখুন</small></label>
                            <div class="bm-money"><span>৳</span><input type="number" step="0.01" min="0" inputmode="decimal" id="countedCash" name="countedCash" value="{{ old('countedCash') }}" placeholder="0" required></div>
                            <p class="bm-count-result" data-count-result aria-live="polite">গোনা টাকা লিখলে পার্থক্য এখানে দেখাবে</p>
                        </div>

                        <div class="bm-count-note" data-count-note @if(!old('differenceNote') && !$errors->has('differenceNote')) hidden @endif>
                            <label class="bm-label" for="differenceNote">পার্থক্যের কারণ <small>বাধ্যতামূলক</small></label>
                            <textarea class="bm-textarea" id="differenceNote" name="differenceNote" rows="2" maxlength="500" placeholder="যেমন: ৫০০ টাকার একটি নোট ভুল লেনদেনে চলে গেছে / খুচরা কম">{{ old('differenceNote') }}</textarea>
                        </div>

                        <div class="bm-close-actions">
                            <button type="submit" class="bm-btn bm-btn-primary"><i class="fa-solid fa-lock" aria-hidden="true"></i> দিন ক্লোজ করুন</button>
                            <p>ক্লোজের পর এই দিনের এন্ট্রি লক হয়ে যাবে। শুধু সুপার অ্যাডমিন রিওপেন করতে পারবেন।</p>
                        </div>
                    </form>
                @else
                    <div class="bm-panel-body">দিনটি এখনো খোলা। এই ক্যাশিয়ারের দিন ক্লোজ করার অনুমতি আপনার নেই।</div>
                @endif
            </section>
        @endif

        {{-- ===== সারসংক্ষেপ টাইল ===== --}}
        <div class="bm-kpis bm-kpis-3 noprint">
            <div class="bm-kpi bm-c-finance">
                <span class="bm-kpi-icon"><i class="fa-solid fa-wallet" aria-hidden="true"></i></span>
                <div class="bm-kpi-body"><span class="bm-kpi-label">ওপেনিং মোট</span><span class="bm-kpi-value">৳ {{ $amount($liquid + $handCash) }}</span><span class="bm-kpi-hint">লিকুইড ৳ {{ $amount($liquid) }} + নগদ ৳ {{ $amount($handCash) }}</span></div>
            </div>
            <div class="bm-kpi bm-c-student">
                <span class="bm-kpi-icon"><i class="fa-solid fa-arrow-down" aria-hidden="true"></i></span>
                <div class="bm-kpi-body"><span class="bm-kpi-label">মোট জমা</span><span class="bm-kpi-value bm-text-credit">৳ {{ $amount($creditTotal) }}</span><span class="bm-kpi-hint">{{ $bn($credit->count()) }} টি লেনদেন</span></div>
            </div>
            <div class="bm-kpi bm-c-result">
                <span class="bm-kpi-icon"><i class="fa-solid fa-arrow-up" aria-hidden="true"></i></span>
                <div class="bm-kpi-body"><span class="bm-kpi-label">মোট উত্তোলন</span><span class="bm-kpi-value bm-text-debit">৳ {{ $amount($debitTotal) }}</span><span class="bm-kpi-hint">{{ $bn($debit->count()) }} টি লেনদেন</span></div>
            </div>
            <div class="bm-kpi bm-c-academic bm-kpi-strong">
                <span class="bm-kpi-icon"><i class="fa-solid fa-sack-dollar" aria-hidden="true"></i></span>
                <div class="bm-kpi-body"><span class="bm-kpi-label">দিন শেষে মোট মূলধন</span><span class="bm-kpi-value">৳ {{ $amount($finalCalc) }}</span><span class="bm-kpi-hint">ওপেনিং + জমা − উত্তোলন</span></div>
            </div>
            <div class="bm-kpi bm-c-website">
                <span class="bm-kpi-icon"><i class="fa-solid fa-building-columns" aria-hidden="true"></i></span>
                <div class="bm-kpi-body"><span class="bm-kpi-label">ক্লোজিং ব্যালেন্স (লিকুইড)</span><span class="bm-kpi-value">{{ $hasEod ? '৳ ' . $amount($lastBalance) : '—' }}</span><span class="bm-kpi-hint">{{ $hasEod ? 'দিন শেষের EOD ব্যালেন্স' : 'এখনো দেওয়া হয়নি' }}</span></div>
            </div>
            <div class="bm-kpi bm-c-attendance">
                <span class="bm-kpi-icon"><i class="fa-solid fa-money-bills" aria-hidden="true"></i></span>
                <div class="bm-kpi-body">
                    <span class="bm-kpi-label">ক্লোজিং ক্যাশ (হাতে নগদ)</span>
                    <span class="bm-kpi-value">{{ $hasEod ? '৳ ' . $amount($eodCash) : '—' }}</span>
                    @if($isShort)
                        <span class="bm-diff bm-diff-short">গোনা ৳ {{ $amount($countedCash) }} · ৳ {{ $amount(abs($cashDiff)) }} শর্ট</span>
                    @elseif($isOver)
                        <span class="bm-diff bm-diff-over">গোনা ৳ {{ $amount($countedCash) }} · ৳ {{ $amount($cashDiff) }} ওভার</span>
                    @elseif($hasCount)
                        <span class="bm-diff bm-diff-ok">গুনে মিলেছে ✓</span>
                    @else
                        <span class="bm-kpi-hint">{{ $hasEod ? 'হিসাব অনুযায়ী (মোট মূলধন − ক্লোজিং ব্যালেন্স)' : 'ক্লোজিং ব্যালেন্স দিলে হিসাব হবে' }}</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- ===== প্রিন্টযোগ্য রিপোর্ট শিট ===== --}}
        <article class="bm-report-sheet" id="printArea">
            <header class="bm-report-top">
                <div>
                    <h2>{{ $serverData->business_name ?? 'Bank Manager' }}</h2>
                    <p>{{ $serverData->bank_name ?? '' }}{{ !empty($serverData?->bank_name) && !empty($serverData?->location) ? ' · ' : '' }}{{ $serverData->location ?? '' }}</p>
                    <p>দৈনিক হিসাব রিপোর্ট (End of Day Summary)</p>
                </div>
                <div class="bm-report-meta">
                    <strong>{{ \App\Support\BnFormat::date($reportCarbon) }}</strong>
                    ক্যাশিয়ার: {{ $reportCashier->name ?? '—' }}<br>
                    অবস্থা: {{ !empty($closing) ? 'ক্লোজড' : 'খোলা' }}
                </div>
            </header>

            {{-- ১. জমা ও উত্তোলনের বিবরণ (পাশাপাশি) --}}
            <div class="bm-report-lists">
                @foreach([['জমার বিবরণ', 'Credit', $credit, $creditTotal, 'bm-text-credit', 'fa-arrow-down', '#1D4ED8'], ['উত্তোলনের বিবরণ', 'Debit', $debit, $debitTotal, 'bm-text-debit', 'fa-arrow-up', '#B93C0A']] as [$title, $en, $rows, $total, $cls, $icon, $color])
                    <section class="bm-report-block">
                        <h3><i class="fa-solid {{ $icon }}" aria-hidden="true" style="color: {{ $color }}"></i> {{ $title }} <small>({{ $bn($rows->count()) }} টি)</small></h3>
                        <table class="bm-rt">
                            <thead>
                                <tr>
                                    <th scope="col" class="bm-sl">ক্র.</th>
                                    <th scope="col">বিবরণ</th>
                                    <th scope="col" class="bm-num">টাকা</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($rows->sortBy('id')->values() as $i => $row)
                                    <tr>
                                        <td class="bm-sl">{{ $bn($i + 1) }}</td>
                                        <td class="bm-desc">{{ $row->details ?: '—' }}</td>
                                        <td class="bm-num">{{ $amount($row->amount) }}</td>
                                    </tr>
                                @empty
                                    <tr><td class="bm-sl">—</td><td class="bm-desc">কোনো {{ $en === 'Credit' ? 'জমা' : 'উত্তোলন' }} নেই</td><td class="bm-num">0</td></tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr><td class="bm-sl"></td><th scope="row">মোট {{ $en === 'Credit' ? 'জমা' : 'উত্তোলন' }}</th><td class="bm-num {{ $cls }}">{{ $amount($total) }}</td></tr>
                            </tfoot>
                        </table>
                    </section>
                @endforeach
            </div>

            {{-- ২. ফাইনাল হিসাব (নিচে, পুরো চওড়া) --}}
            <section class="bm-report-block bm-report-final">
                <h3><i class="fa-solid fa-calculator" aria-hidden="true" style="color: var(--bm-accent)"></i> ফাইনাল হিসাব</h3>
                @if($hasCapital)
                    <div class="bm-final-grid">
                        <table class="bm-rt bm-rt-summary">
                            <caption>মূলধনের হিসাব</caption>
                            <tbody>
                                <tr><th scope="row">ওপেনিং ব্যালেন্স (লিকুইড)</th><td class="bm-num">{{ $amount($liquid) }}</td></tr>
                                <tr><th scope="row">ওপেনিং ক্যাশ (হাতে নগদ)</th><td class="bm-num">{{ $amount($handCash) }}</td></tr>
                                <tr class="bm-rt-strong"><th scope="row">ওপেনিং মোট</th><td class="bm-num">{{ $amount($liquid + $handCash) }}</td></tr>
                                <tr><th scope="row">+ মোট জমা</th><td class="bm-num bm-text-credit">{{ $amount($creditTotal) }}</td></tr>
                                <tr><th scope="row">− মোট উত্তোলন</th><td class="bm-num bm-text-debit">{{ $amount($debitTotal) }}</td></tr>
                            </tbody>
                            <tfoot>
                                <tr class="bm-rt-capital"><th scope="row">দিন শেষে মোট মূলধন</th><td class="bm-num">{{ $amount($finalCalc) }}</td></tr>
                            </tfoot>
                        </table>

                        <table class="bm-rt bm-rt-summary">
                            <caption>ক্লোজিং</caption>
                            <tbody>
                                <tr><th scope="row">ক্লোজিং ব্যালেন্স (লিকুইড)</th><td class="bm-num">{{ $hasEod ? $amount($lastBalance) : '—' }}</td></tr>
                                <tr><th scope="row">হিসাব অনুযায়ী ক্যাশ</th><td class="bm-num">{{ $hasEod ? $amount($eodCash) : '—' }}</td></tr>
                                <tr><th scope="row">গুনে পাওয়া ক্যাশ</th><td class="bm-num">{{ $hasCount ? $amount($countedCash) : (empty($closing) ? 'ক্লোজের সময় গোনা হবে' : 'গোনা হয়নি') }}</td></tr>
                                <tr class="{{ $isShort ? 'bm-rt-short' : ($isOver ? 'bm-rt-over' : '') }}">
                                    <th scope="row">পার্থক্য {{ $isShort ? '(শর্ট)' : ($isOver ? '(ওভার)' : '') }}</th>
                                    <td class="bm-num">{{ $hasCount ? ($isShort ? '− ' : ($isOver ? '+ ' : '')) . $amount(abs($cashDiff)) : '—' }}</td>
                                </tr>
                                @if($hasCount && !empty($closing->difference_note))
                                    <tr><th scope="row">পার্থক্যের কারণ</th><td class="bm-desc">{{ $closing->difference_note }}</td></tr>
                                @endif
                            </tbody>
                            <tfoot>
                                <tr><th scope="row">ক্লোজিং মোট (ব্যালেন্স + {{ $hasCount ? 'গোনা ' : '' }}ক্যাশ)</th><td class="bm-num">{{ $hasEod ? $amount($lastBalance + ($hasCount ? $countedCash : $eodCash)) : '—' }}</td></tr>
                            </tfoot>
                        </table>
                    </div>
                    <p class="bm-report-note">হিসাব অনুযায়ী ক্যাশ = মোট মূলধন − ক্লোজিং ব্যালেন্স, অর্থাৎ ড্রয়ারে যত নগদ থাকা উচিত। দিন ক্লোজের সময় গুনে পাওয়া ক্যাশ এর সাথে মেলানো হয়; কম হলে শর্ট, বেশি হলে ওভার। গোনা ক্যাশ থাকলে ক্লোজিং মোট আর মোট মূলধনের পার্থক্যই আসল গরমিল।</p>
                @else
                    <div class="bm-empty-state" style="border: 1px dashed #CFD8E1; border-radius: 12px;">
                        <i class="fa-solid fa-calculator" aria-hidden="true"></i>
                        এই দিনের ওপেনিং হিসাব নেই
                    </div>
                @endif
            </section>

            <div class="bm-report-sign" aria-hidden="true">
                <span>ক্যাশিয়ারের স্বাক্ষর</span>
                <span>ম্যানেজার / মালিকের স্বাক্ষর</span>
            </div>
        </article>
    @else
        <div class="bm-panel noprint">
            <div class="bm-empty-state">
                <i class="fa-solid fa-file-invoice" aria-hidden="true"></i>
                ক্যাশিয়ার ও তারিখ বাছাই করে "রিপোর্ট দেখুন" চাপুন
            </div>
        </div>
    @endif
</div>
@push('scripts')
<script>
    // গুনে পাওয়া ক্যাশ লিখলে সঙ্গে সঙ্গে পার্থক্য দেখানো; না মিললে কারণের ঘর খোলা
    (function () {
        var form = document.querySelector('form[data-bm-count]');
        if (!form) { return; }
        var expected = parseFloat(form.dataset.expected || 0);
        var input = form.querySelector('#countedCash');
        var result = form.querySelector('[data-count-result]');
        var noteBox = form.querySelector('[data-count-note]');
        var note = form.querySelector('#differenceNote');
        function fmt(n) {
            n = Math.round(Math.abs(n) * 100) / 100;
            var parts = n.toFixed(n % 1 ? 2 : 0).split('.');
            var w = parts[0], last3 = w.slice(-3), rest = w.slice(0, -3);
            if (rest) { last3 = ',' + last3; rest = rest.replace(/\B(?=(\d{2})+(?!\d))/g, ','); }
            return '৳ ' + rest + last3 + (parts[1] ? '.' + parts[1] : '');
        }
        function update() {
            result.className = 'bm-count-result';
            if (input.value === '') {
                result.textContent = 'গোনা টাকা লিখলে পার্থক্য এখানে দেখাবে';
                noteBox.hidden = true; note.required = false;
                return;
            }
            var diff = Math.round((parseFloat(input.value) - expected) * 100) / 100;
            if (Math.abs(diff) < 0.01) {
                result.textContent = '✓ হিসাবের সাথে মিলেছে';
                result.classList.add('is-ok');
                noteBox.hidden = true; note.required = false;
            } else if (diff < 0) {
                result.textContent = '⚠ ' + fmt(diff) + ' কম (শর্ট)';
                result.classList.add('is-short');
                noteBox.hidden = false; note.required = true;
            } else {
                result.textContent = '+ ' + fmt(diff) + ' বেশি (ওভার)';
                result.classList.add('is-over');
                noteBox.hidden = false; note.required = true;
            }
        }
        input.addEventListener('input', update);
        update();
    })();
</script>
@endpush
@endsection
