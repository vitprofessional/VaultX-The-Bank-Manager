@extends('adminPanel.include')
@section('calculasTitle') অডিট লগ @endsection
@section('calculasBody')
@php
    use App\Support\AuditLabels as L;
    use App\Support\BnFormat;
    $bn = fn ($v) => BnFormat::digits($v);
    $q = request()->query();
    $link = fn (array $over) => route('auditLog', array_filter(array_merge($q, $over), fn ($x) => $x !== null && $x !== ''));
    $kind = request('kind');
    $skip = ['id', 'created_at', 'updated_at', 'session_version', 'last_login_at', 'last_login_ip'];
    $show = fn ($x) => $x === null || $x === '' ? '—' : (is_scalar($x) ? (is_bool($x) ? ($x ? 'হ্যাঁ' : 'না') : (string) $x) : json_encode($x, JSON_UNESCAPED_UNICODE));
@endphp

<div class="bm-page bm-c-people">
    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>অডিট লগ</h1>
            <p>কে, কখন, কোন হিসাব বা তথ্য তৈরি, বদল বা মুছেছেন — শুধু সুপার অ্যাডমিন দেখতে পান।</p>
        </div>
        <div class="bm-head-actions">
            <a class="bm-btn bm-btn-ghost bm-btn-sm" href="{{ route('auditLogCsv', $q) }}"><i class="fa-solid fa-download" aria-hidden="true"></i> CSV ডাউনলোড</a>
            <button type="button" class="bm-btn bm-btn-ghost bm-btn-sm" onclick="window.print()"><i class="fa-solid fa-print" aria-hidden="true"></i> প্রিন্ট</button>
        </div>
    </header>

    @if(session()->has('error'))
        <div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ session('error') }}</span></div>
    @endif

    <div class="bm-kpis bm-no-print">
        <div class="bm-kpi bm-c-people"><span class="bm-kpi-icon"><i class="fa-solid fa-list" aria-hidden="true"></i></span><div class="bm-kpi-body"><span class="bm-kpi-label">আজকের কাজ</span><span class="bm-kpi-value">{{ $bn($kpi['today']) }}টি</span><span class="bm-kpi-hint">{{ $bn($kpi['todayUsers']) }} জন ইউজার</span></div></div>
        <div class="bm-kpi bm-c-danger"><span class="bm-kpi-icon"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></span><div class="bm-kpi-body"><span class="bm-kpi-label">মোছা / রিওপেন</span><span class="bm-kpi-value">{{ $bn($kpi['danger']) }}টি</span><span class="bm-kpi-hint">আজ</span></div></div>
        <div class="bm-kpi bm-c-warn"><span class="bm-kpi-icon"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></span><div class="bm-kpi-body"><span class="bm-kpi-label">ব্যর্থ লগইন</span><span class="bm-kpi-value">{{ $bn($kpi['failed']) }}টি</span><span class="bm-kpi-hint">গত ২৪ ঘণ্টায়</span></div></div>
        <div class="bm-kpi bm-c-website"><span class="bm-kpi-icon"><i class="fa-solid fa-user" aria-hidden="true"></i></span><div class="bm-kpi-body"><span class="bm-kpi-label">সবচেয়ে সক্রিয়</span><span class="bm-kpi-value">{{ $kpi['busyName'] ?? '—' }}</span><span class="bm-kpi-hint">{{ $kpi['busyName'] ? $bn($kpi['busyCount']) . 'টি কাজ আজ' : 'আজ কোনো কাজ নেই' }}</span></div></div>
    </div>

    <section class="bm-panel bm-no-print">
        <div class="bm-panel-head bm-c-people"><span class="bm-card-icon"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></span><h2>ফিল্টার</h2></div>
        <form class="bm-panel-body" method="GET" action="{{ route('auditLog') }}">
            @if($kind)<input type="hidden" name="kind" value="{{ $kind }}">@endif
            <div class="bm-audit-filter">
                <div><label class="bm-label" for="f-from">তারিখ থেকে</label><input type="date" id="f-from" name="from" value="{{ request('from') }}" class="form-control"></div>
                <div><label class="bm-label" for="f-to">তারিখ পর্যন্ত</label><input type="date" id="f-to" name="to" value="{{ request('to') }}" class="form-control"></div>
                <div><label class="bm-label" for="f-emp">ইউজার</label>
                    <select id="f-emp" name="employee" class="form-select"><option value="">সবাই</option>@foreach($employees as $emp)<option value="{{ $emp->id }}" @selected((string) request('employee') === (string) $emp->id)>{{ $emp->name }}</option>@endforeach</select></div>
                <div><label class="bm-label" for="f-mod">মডিউল</label>
                    <select id="f-mod" name="module" class="form-select"><option value="">সব মডিউল</option>@foreach(L::MODULE_FILTER as $mk => [$ml])<option value="{{ $mk }}" @selected(request('module') === $mk)>{{ $ml }}</option>@endforeach</select></div>
                <div style="grid-column: span 2"><label class="bm-label" for="f-q">খুঁজুন</label><input type="search" id="f-q" name="q" value="{{ request('q') }}" class="form-control" placeholder="অ্যাকাউন্ট নম্বর, নাম বা বিবরণ"></div>
                <div class="d-flex gap-2"><button type="submit" class="bm-btn bm-btn-primary"><i class="fa-solid fa-filter" aria-hidden="true"></i> দেখুন</button><a href="{{ route('auditLog') }}" class="bm-btn bm-btn-ghost" aria-label="ফিল্টার মুছুন" title="ফিল্টার মুছুন"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i></a></div>
            </div>
            <div class="bm-chip-row">
                <span>কাজের ধরন:</span>
                <a class="bm-pill-link {{ !$kind ? 'is-on' : '' }}" href="{{ $link(['kind' => null, 'page' => null]) }}">সব</a>
                @foreach(L::KINDS as $kk => $kl)<a class="bm-pill-link {{ $kind === $kk ? 'is-on' : '' }}" href="{{ $link(['kind' => $kk, 'page' => null]) }}">{{ $kl }}</a>@endforeach
                <span style="margin-left:auto">দ্রুত:</span>
                <a class="bm-pill-link" href="{{ $link(['from' => now()->toDateString(), 'to' => now()->toDateString(), 'page' => null]) }}">আজ</a>
                <a class="bm-pill-link" href="{{ $link(['from' => now()->subDays(6)->toDateString(), 'to' => now()->toDateString(), 'page' => null]) }}">গত ৭ দিন</a>
                <a class="bm-pill-link" href="{{ $link(['from' => now()->startOfMonth()->toDateString(), 'to' => now()->toDateString(), 'page' => null]) }}">এই মাস</a>
            </div>
        </form>
    </section>

    <section class="bm-panel">
        <div class="bm-panel-head bm-c-people"><span class="bm-card-icon"><i class="fa-solid fa-clock" aria-hidden="true"></i></span><h2>রেকর্ড</h2></div>
        <div class="bm-panel-body">
            <div class="bm-table-wrap">
                <table class="bm-table bm-audit-table">
                    <thead><tr><th scope="col">সময়</th><th scope="col">ইউজার</th><th scope="col">মডিউল</th><th scope="col">কাজ</th><th scope="col">বিবরণ</th><th scope="col">আইপি</th><th scope="col" class="bm-no-print"><span class="visually-hidden">বিস্তারিত</span></th></tr></thead>
                    <tbody>
                    @forelse($logs as $log)
                        @php
                            [$modName, $modPal] = L::module($log->action);
                            $danger = L::isDanger($log->action);
                            $old = $log->old_values ?? []; $new = $log->new_values ?? [];
                            $keys = array_values(array_diff(array_unique(array_merge(array_keys($old), array_keys($new))), $skip));
                            $changed = $old && $new ? array_values(array_filter($keys, fn ($k) => json_encode($old[$k] ?? null) !== json_encode($new[$k] ?? null))) : [];
                            $hasDetail = $changed || (($old xor $new) && $keys);
                        @endphp
                        <tr>
                            <td class="text-nowrap">{{ BnFormat::dayMonth($log->created_at) }}<small class="d-block text-muted">{{ $bn($log->created_at->format('h:i')) }} {{ $log->created_at->format('A') }}</small></td>
                            <td><strong>{{ $log->employee_name ?? 'অজানা' }}</strong>@if($log->employee_role)<small class="d-block text-muted">{{ L::ROLES[$log->employee_role] ?? '' }}</small>@endif</td>
                            <td><span class="bm-tag bm-c-{{ $modPal }}">{{ $modName }}</span></td>
                            <td><span class="bm-tag {{ $danger ? 'bm-c-danger' : 'bm-c-system' }}">{{ L::action($log->action) }}</span>@if($log->subject_type)<small class="d-block text-muted">{{ $log->subject_type }} #{{ $log->subject_id }}</small>@endif</td>
                            <td class="bm-desc">@if($log->description){{ $log->description }}@elseif($log->action === 'auth.login_failed' && !empty($new['loginId']))আইডি: {{ $new['loginId'] }}@else <span class="text-muted">—</span>@endif</td>
                            <td class="bm-mono text-muted small">{{ $log->ip_address }}</td>
                            <td class="bm-no-print">@if($hasDetail)<button type="button" class="bm-icon-btn" data-diff="d{{ $log->id }}" aria-expanded="false" aria-label="আগে-পরের মান দেখুন" title="আগে-পরের মান"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>@endif</td>
                        </tr>
                        @if($hasDetail)
                            <tr class="bm-diff-row" id="d{{ $log->id }}" hidden><td colspan="7">
                                @if($old && $new)
                                    <div class="bm-diff"><div class="is-old"><b>আগে</b>@foreach($changed as $k)<div><code>{{ $k }}</code>: {{ $show($old[$k] ?? null) }}</div>@endforeach</div><div class="is-new"><b>পরে</b>@foreach($changed as $k)<div><code>{{ $k }}</code>: {{ $show($new[$k] ?? null) }}</div>@endforeach</div></div>
                                @else
                                    <div class="bm-diff"><div class="{{ $new ? 'is-new' : 'is-old' }}"><b>{{ $new ? 'নতুন তথ্য' : 'মোছার আগের তথ্য' }}</b>@foreach($keys as $k)@php $val = ($new ?: $old)[$k] ?? null; @endphp @if($val !== null && $val !== '')<div><code>{{ $k }}</code>: {{ $show($val) }}</div>@endif @endforeach</div></div>
                                @endif
                            </td></tr>
                        @endif
                    @empty
                        <tr><td colspan="7"><div class="bm-empty-state"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> কোনো রেকর্ড পাওয়া যায়নি।</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="bm-pager bm-no-print">
                <span>{{ $logs->total() ? $bn($logs->firstItem()) . '–' . $bn($logs->lastItem()) . ' / মোট ' . $bn($logs->total()) . 'টি রেকর্ড' : '' }}</span>
                {{ $logs->onEachSide(1)->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </section>
</div>
<script>
document.querySelectorAll('[data-diff]').forEach(function (b) {
    b.addEventListener('click', function () {
        var row = document.getElementById(b.dataset.diff);
        var open = row.hasAttribute('hidden');
        if (open) row.removeAttribute('hidden'); else row.setAttribute('hidden', '');
        b.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
});
</script>
@endsection
