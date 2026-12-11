@extends('adminPanel.include')
@section('calculasTitle') দৈনিক খরচ @endsection
@section('calculasBody')
@php
    use App\Support\BnFormat;
    use App\Models\Expense;
    $bn = fn ($v) => BnFormat::digits($v);
    $taka = fn ($v) => BnFormat::taka($v);
    $sum = $list->sum(fn ($e) => (float) $e->amount);
    $q = request()->query();
    $mf = request('method_filter');
    $link = fn (array $o) => route('expenseList', array_filter(array_merge($q, $o), fn ($x) => $x !== null && $x !== ''));
    $maxBar = max(1, (float) ($byCat->first() ?? 1));
@endphp

<div class="bm-page bm-c-result">
    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid fa-receipt" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>দৈনিক খরচ</h1>
            <p>আউটলেটের দৈনন্দিন খরচ এক জায়গায় — খাত, প্রাপক, ভাউচার ও রসিদসহ।</p>
        </div>
        <div class="bm-head-actions">
            <a class="bm-btn bm-btn-primary bm-btn-sm" href="{{ route('expenseCreate') }}"><i class="fa-solid fa-plus" aria-hidden="true"></i> নতুন খরচ</a>
            <a class="bm-btn bm-btn-ghost bm-btn-sm" href="{{ route('expenseReport') }}"><i class="fa-solid fa-chart-column" aria-hidden="true"></i> মাসিক রিপোর্ট</a>
        </div>
    </header>

    @if(session()->has('success'))<div class="alert alert-success mb-0"><i class="fa-solid fa-circle-check"></i> <span>{{ session('success') }}</span></div>@endif
    @if(session()->has('error'))<div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ session('error') }}</span></div>@endif

    <div class="bm-note"><i class="fa-solid fa-circle-info" aria-hidden="true"></i><span>এটা আলাদা খরচের খাতা — দিনের ক্যাশ, ক্লোজিং ও রিপোর্টের হিসাবে এর কোনো যোগ-বিয়োগ হয় না। শুধু সুপার অ্যাডমিন, জেনারেল অ্যাডমিন ও ম্যানেজার এন্ট্রি দিতে ও দেখতে পারেন।</span></div>

    <div class="bm-kpis">
        <div class="bm-kpi bm-c-result"><span class="bm-kpi-icon"><i class="fa-solid fa-wallet" aria-hidden="true"></i></span><div class="bm-kpi-body"><span class="bm-kpi-label">আজকের খরচ</span><span class="bm-kpi-value">{{ $taka($todayTotal) }}</span><span class="bm-kpi-hint">{{ $bn($todayCount) }}টি এন্ট্রি</span></div></div>
        <div class="bm-kpi bm-c-danger"><span class="bm-kpi-icon"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i></span><div class="bm-kpi-body"><span class="bm-kpi-label">এই মাসের খরচ</span><span class="bm-kpi-value">{{ $taka($monthTotal) }}</span><span class="bm-kpi-hint">{{ $bn($monthCount) }}টি এন্ট্রি · {{ BnFormat::monthYear(now()) }}</span></div></div>
        <div class="bm-kpi bm-c-staff"><span class="bm-kpi-icon"><i class="fa-solid fa-tag" aria-hidden="true"></i></span><div class="bm-kpi-body"><span class="bm-kpi-label">সবচেয়ে বেশি খাত</span><span class="bm-kpi-value">{{ $topCat ?? '—' }}</span><span class="bm-kpi-hint">{{ $topCat ? $taka($topAmount) . ' · ' . $bn(round($topAmount / max(1, $monthTotal) * 100)) . '%' : 'এই মাসে এখনো নেই' }}</span></div></div>
        <div class="bm-kpi bm-c-website"><span class="bm-kpi-icon"><i class="fa-solid fa-chart-column" aria-hidden="true"></i></span><div class="bm-kpi-body"><span class="bm-kpi-label">গড় প্রতিদিন</span><span class="bm-kpi-value">{{ $taka(round($monthTotal / $days)) }}</span><span class="bm-kpi-hint">{{ $bn($days) }} দিনে</span></div></div>
    </div>

    <div class="bm-layout bm-layout-exp">
        <div class="bm-stack">
            <section class="bm-panel">
                <div class="bm-panel-head bm-c-result"><span class="bm-card-icon"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></span><h2>ফিল্টার</h2></div>
                <form class="bm-panel-body" method="GET" action="{{ route('expenseList') }}">
                    @if($mf)<input type="hidden" name="method_filter" value="{{ $mf }}">@endif
                    <div class="bm-audit-filter">
                        <div><label class="bm-label" for="f-from">তারিখ থেকে</label><input type="date" id="f-from" name="from" value="{{ $from->toDateString() }}" class="form-control"></div>
                        <div><label class="bm-label" for="f-to">তারিখ পর্যন্ত</label><input type="date" id="f-to" name="to" value="{{ $to->toDateString() }}" class="form-control"></div>
                        <div><label class="bm-label" for="f-cat">খাত</label><select id="f-cat" name="category" class="form-select"><option value="">সব খাত</option>@foreach($allCategories as $c)<option value="{{ $c->id }}" @selected((string) request('category') === (string) $c->id)>{{ $c->name }}</option>@endforeach</select></div>
                        <div style="grid-column: span 2"><label class="bm-label" for="f-q">খুঁজুন</label><input type="search" id="f-q" name="q" value="{{ request('q') }}" class="form-control" placeholder="প্রাপক, ভাউচার নম্বর বা বিবরণ"></div>
                        <div class="d-flex gap-2"><button type="submit" class="bm-btn bm-btn-primary"><i class="fa-solid fa-filter" aria-hidden="true"></i> দেখুন</button><a href="{{ route('expenseList') }}" class="bm-btn bm-btn-ghost" aria-label="ফিল্টার মুছুন" title="ফিল্টার মুছুন"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i></a></div>
                    </div>
                    <div class="bm-chip-row">
                        <span>পদ্ধতি:</span>
                        <a class="bm-pill-link {{ !$mf ? 'is-on' : '' }}" href="{{ $link(['method_filter' => null]) }}">সব</a>
                        @foreach(Expense::METHODS as $k => $l)<a class="bm-pill-link {{ $mf === $k ? 'is-on' : '' }}" href="{{ $link(['method_filter' => $k]) }}">{{ $l }}</a>@endforeach
                        <span style="margin-left:auto">দ্রুত:</span>
                        <a class="bm-pill-link" href="{{ $link(['from' => now()->toDateString(), 'to' => now()->toDateString()]) }}">আজ</a>
                        <a class="bm-pill-link" href="{{ $link(['from' => now()->subDays(6)->toDateString(), 'to' => now()->toDateString()]) }}">গত ৭ দিন</a>
                        <a class="bm-pill-link" href="{{ $link(['from' => now()->startOfMonth()->toDateString(), 'to' => now()->toDateString()]) }}">এই মাস</a>
                    </div>
                </form>
            </section>

            <section class="bm-panel">
                <div class="bm-panel-head bm-c-result"><span class="bm-card-icon"><i class="fa-solid fa-list" aria-hidden="true"></i></span><h2>খরচের তালিকা</h2>
                    <a class="bm-btn bm-btn-ghost bm-btn-sm ms-auto" href="{{ route('expenseCsv', request()->query()) }}"><i class="fa-solid fa-download" aria-hidden="true"></i> CSV</a></div>
                <div class="bm-panel-body">
                    @if($list->isEmpty())
                        <div class="bm-empty-state"><i class="fa-solid fa-receipt" aria-hidden="true"></i> এই সময়ে কোনো খরচ নেই।<div class="mt-3"><a class="bm-btn bm-btn-primary bm-btn-sm" href="{{ route('expenseCreate') }}"><i class="fa-solid fa-plus" aria-hidden="true"></i> প্রথম খরচ লিখুন</a></div></div>
                    @else
                    <div class="bm-table-wrap">
                        <table class="bm-table">
                            <thead><tr><th scope="col">তারিখ</th><th scope="col">খাত</th><th scope="col">প্রাপক</th><th scope="col">ভাউচার</th><th scope="col">পদ্ধতি</th><th scope="col">পরিমাণ</th><th scope="col">রসিদ</th><th scope="col">লিখেছেন</th><th scope="col" class="bm-actions"><span class="visually-hidden">কাজ</span></th></tr></thead>
                            <tbody>
                            @foreach($list as $e)
                                <tr>
                                    <td class="text-nowrap">{{ BnFormat::dayMonth($e->expense_date) }}</td>
                                    <td><span class="bm-tag bm-c-{{ \App\Models\ExpenseCategory::palette($e->category->name ?? '') }}">{{ $e->category->name ?? '—' }}</span></td>
                                    <td>{{ $e->payee ?: '—' }}@if($e->note)<small class="d-block text-muted">{{ \Illuminate\Support\Str::limit($e->note, 40) }}</small>@endif</td>
                                    <td class="bm-mono">{{ $e->voucher_no ?: '—' }}</td>
                                    <td>{{ Expense::METHODS[$e->payment_method] ?? '—' }}</td>
                                    <td class="text-nowrap"><strong>{{ $taka($e->amount) }}</strong></td>
                                    <td>@if($e->receipt_path && file_exists(public_path($e->receipt_path)))<a href="{{ asset('public/' . $e->receipt_path) }}" target="_blank" rel="noopener" class="bm-icon-btn" aria-label="রসিদ দেখুন" title="রসিদ দেখুন"><i class="fa-solid fa-image" aria-hidden="true"></i></a>@else<span class="text-muted">—</span>@endif</td>
                                    <td>{{ $e->creator->name ?? '—' }}</td>
                                    <td class="bm-actions">
                                        <a href="{{ route('expenseEdit', ['id' => $e->id]) }}" class="bm-icon-btn" aria-label="সম্পাদনা" title="সম্পাদনা"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
                                        <form method="POST" action="{{ route('expenseDelete', ['id' => $e->id]) }}" class="d-inline" onsubmit="return confirm('এই খরচটি বাতিল করবেন? অডিট লগে রেকর্ড থাকবে।')">@csrf<button type="submit" class="bm-icon-btn bm-icon-btn-danger" aria-label="বাতিল করুন" title="বাতিল করুন"><i class="fa-solid fa-trash" aria-hidden="true"></i></button></form>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                            <tfoot><tr><th scope="row" colspan="5">নির্বাচিত সময়ের মোট ({{ $bn($list->count()) }}টি এন্ট্রি)</th><th colspan="4">{{ $taka($sum) }}</th></tr></tfoot>
                        </table>
                    </div>
                    @endif
                </div>
            </section>
        </div>

        <section class="bm-panel">
            <div class="bm-panel-head bm-c-result"><span class="bm-card-icon"><i class="fa-solid fa-chart-column" aria-hidden="true"></i></span><h2>খাত অনুযায়ী (এই মাস)</h2></div>
            <div class="bm-panel-body">
                @forelse($byCat as $cid => $amt)
                    <div class="bm-bar-row"><div><span>{{ $allCategories[$cid]->name ?? '—' }}</span><b>{{ $taka($amt) }}</b></div><div class="bm-bar-track"><span class="bm-c-{{ \App\Models\ExpenseCategory::palette($allCategories[$cid]->name ?? '') }}" style="width: {{ round($amt / $maxBar * 100) }}%"></span></div></div>
                @empty
                    <div class="bm-empty-state"><i class="fa-solid fa-chart-column" aria-hidden="true"></i> এই মাসে এখনো খরচ নেই।</div>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
