@extends('adminPanel.include')
@section('calculasTitle') মাসিক খরচ রিপোর্ট @endsection
@section('calculasBody')
@php
    use App\Support\BnFormat;
    use App\Models\Expense;
    $bn = fn ($v) => BnFormat::digits($v);
    $taka = fn ($v) => BnFormat::taka($v);
    $daysShown = $upto->day;
    $maxDay = max(1, (float) ($byDay->max() ?? 1));
    $diff = $total - $prev;
    $peakDay = $byDay->sortDesc()->keys()->first();
@endphp
<div class="bm-page bm-c-result">
    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid fa-chart-column" aria-hidden="true"></i></span>
        <div class="bm-head-copy"><h1>মাসিক খরচ রিপোর্ট</h1><p>খাত, দিন ও পেমেন্ট পদ্ধতি অনুযায়ী এক মাসের খরচের সারাংশ।</p></div>
        <div class="bm-head-actions">
            <a class="bm-btn bm-btn-ghost bm-btn-sm" href="{{ route('expenseCsv', ['from' => $start->toDateString(), 'to' => $start->copy()->endOfMonth()->toDateString()]) }}"><i class="fa-solid fa-download" aria-hidden="true"></i> CSV</a>
            <button type="button" class="bm-btn bm-btn-ghost bm-btn-sm" onclick="window.print()"><i class="fa-solid fa-print" aria-hidden="true"></i> প্রিন্ট</button>
            <a class="bm-btn bm-btn-ghost bm-btn-sm" href="{{ route('expenseList') }}"><i class="fa-solid fa-list" aria-hidden="true"></i> খরচের তালিকা</a>
        </div>
    </header>

    <form method="GET" action="{{ route('expenseReport') }}" class="bm-no-print d-flex gap-2 align-items-end flex-wrap">
        <div><label class="bm-label" for="month">মাস</label><input type="month" id="month" name="month" value="{{ $start->format('Y-m') }}" class="form-control" max="{{ now()->format('Y-m') }}"></div>
        <button type="submit" class="bm-btn bm-btn-primary">দেখুন</button>
    </form>

    <div class="bm-kpis">
        <div class="bm-kpi bm-c-result"><span class="bm-kpi-icon"><i class="fa-solid fa-wallet" aria-hidden="true"></i></span><div class="bm-kpi-body"><span class="bm-kpi-label">মোট খরচ</span><span class="bm-kpi-value">{{ $taka($total) }}</span><span class="bm-kpi-hint">{{ BnFormat::monthYear($start) }}</span></div></div>
        <div class="bm-kpi bm-c-website"><span class="bm-kpi-icon"><i class="fa-solid fa-receipt" aria-hidden="true"></i></span><div class="bm-kpi-body"><span class="bm-kpi-label">এন্ট্রি</span><span class="bm-kpi-value">{{ $bn($count) }}টি</span><span class="bm-kpi-hint">{{ $bn($writers) }} জন লিখেছেন</span></div></div>
        <div class="bm-kpi bm-c-finance"><span class="bm-kpi-icon"><i class="fa-solid fa-chart-column" aria-hidden="true"></i></span><div class="bm-kpi-body"><span class="bm-kpi-label">গড় প্রতিদিন</span><span class="bm-kpi-value">{{ $taka(round($total / max(1, $daysShown))) }}</span><span class="bm-kpi-hint">{{ $bn($daysShown) }} দিনে</span></div></div>
        <div class="bm-kpi bm-c-staff"><span class="bm-kpi-icon"><i class="fa-solid fa-image" aria-hidden="true"></i></span><div class="bm-kpi-body"><span class="bm-kpi-label">রসিদসহ</span><span class="bm-kpi-value">{{ $bn($withReceipt) }}টি</span><span class="bm-kpi-hint">{{ $count ? $bn(round($withReceipt / $count * 100)) . '% এন্ট্রিতে ছবি আছে' : '—' }}</span></div></div>
    </div>

    <div class="bm-layout bm-layout-exp">
        <div class="bm-stack">
            <section class="bm-panel">
                <div class="bm-panel-head bm-c-result"><span class="bm-card-icon"><i class="fa-solid fa-tag" aria-hidden="true"></i></span><h2>খাত অনুযায়ী</h2></div>
                <div class="bm-panel-body"><div class="bm-table-wrap"><table class="bm-table">
                    <thead><tr><th scope="col">খাত</th><th scope="col" class="text-end">এন্ট্রি</th><th scope="col" class="text-end">মোট</th><th scope="col" class="text-end">অংশ</th></tr></thead>
                    <tbody>
                    @forelse($byCat as $r)
                        <tr><td><span class="bm-tag bm-c-{{ \App\Models\ExpenseCategory::palette($r['name']) }}">{{ $r['name'] }}</span></td><td class="text-end">{{ $bn($r['count']) }}টি</td><td class="text-end"><strong>{{ $taka($r['sum']) }}</strong></td><td class="text-end text-muted">{{ $bn(round($r['sum'] / max(1, $total) * 100)) }}%</td></tr>
                    @empty
                        <tr><td colspan="4"><div class="bm-empty-state"><i class="fa-solid fa-receipt" aria-hidden="true"></i> এই মাসে কোনো খরচ নেই।</div></td></tr>
                    @endforelse
                    </tbody>
                    @if($count)<tfoot><tr><th scope="row">মোট</th><th class="text-end">{{ $bn($count) }}টি</th><th class="text-end">{{ $taka($total) }}</th><th></th></tr></tfoot>@endif
                </table></div></div>
            </section>
            <section class="bm-panel">
                <div class="bm-panel-head bm-c-result"><span class="bm-card-icon"><i class="fa-solid fa-chart-simple" aria-hidden="true"></i></span><h2>প্রতিদিনের খরচ</h2></div>
                <div class="bm-panel-body">
                    <div class="bm-day-bars" role="img" aria-label="প্রতিদিনের খরচের বার চার্ট">
                        @for($d = 1; $d <= $daysShown; $d++)
                            @php $val = (float) ($byDay[$d] ?? 0); @endphp
                            <div title="{{ $bn($d) }} তারিখ: {{ $taka($val) }}"><span style="height: {{ max(2, round($val / $maxDay * 100)) }}%"></span><small>{{ $bn($d) }}</small></div>
                        @endfor
                    </div>
                    @if($peakDay)<div class="bm-help">সবচেয়ে বেশি: {{ $bn($peakDay) }} তারিখ {{ $taka($byDay[$peakDay]) }}।</div>@endif
                </div>
            </section>
        </div>
        <div class="bm-stack">
            <section class="bm-panel">
                <div class="bm-panel-head bm-c-result"><span class="bm-card-icon"><i class="fa-solid fa-mobile-screen" aria-hidden="true"></i></span><h2>পেমেন্ট পদ্ধতি</h2></div>
                <div class="bm-panel-body"><div class="bm-method-grid">
                    @foreach(Expense::METHODS as $k => $l)<div><small>{{ $l }}</small><strong>{{ $taka($byMethod[$k]['sum'] ?? 0) }}</strong><small>{{ $bn($byMethod[$k]['count'] ?? 0) }}টি এন্ট্রি</small></div>@endforeach
                </div></div>
            </section>
            <section class="bm-panel">
                <div class="bm-panel-head bm-c-result"><span class="bm-card-icon"><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i></span><h2>আগের মাসের সাথে</h2></div>
                <div class="bm-panel-body"><dl class="bm-dl-grid">
                    <dt>{{ BnFormat::monthYear($start->copy()->subMonth()) }}</dt><dd>{{ $taka($prev) }}</dd>
                    <dt>{{ BnFormat::monthYear($start) }}</dt><dd>{{ $taka($total) }}</dd>
                    <dt>পার্থক্য</dt><dd class="{{ $diff > 0 ? 'bm-text-debit' : 'bm-text-credit' }}">{{ $diff > 0 ? '+' : ($diff < 0 ? '−' : '') }} {{ $taka(abs($diff)) }}</dd>
                </dl></div>
            </section>
        </div>
    </div>
</div>
@endsection
