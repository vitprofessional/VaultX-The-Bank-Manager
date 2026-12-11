@extends('adminPanel.include')
@section('calculasTitle') ডিপিএস তালিকা @endsection
@section('calculasBody')
@php
    use App\Support\BnFormat;
    use App\Models\DpsAccount;
    $bn = fn ($v) => BnFormat::digits($v);
    $today = now()->startOfDay();
    $running = $all->where('status', 'running');
    $soon = $running->filter(fn ($d) => $d->maturity_date->gte($today) && $d->maturity_date->lte($today->copy()->addMonthsNoOverflow(3)));
    $overdue = $running->filter(fn ($d) => $d->maturity_date->lt($today));
    $closedCount = $all->count() - $running->count();
    $isSuper = Session::has('superAdmin');
@endphp

<div class="bm-page bm-c-result">
    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid fa-piggy-bank" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>ডিপিএস তালিকা</h1>
            <p>আউটলেট থেকে খোলা সব ডিপিএস। নাম, মোবাইল বা ডিপিএস নম্বর দিয়ে খুঁজুন।</p>
        </div>
        <div class="bm-head-actions">
            <a class="bm-btn bm-btn-ghost bm-btn-sm" href="{{ route('dpsMaturity') }}"><i class="fa-solid fa-flag-checkered" aria-hidden="true"></i> মেয়াদপূর্তি</a>
            <a class="bm-btn bm-btn-primary bm-btn-sm" href="{{ route('dpsCreate') }}"><i class="fa-solid fa-circle-plus" aria-hidden="true"></i> নতুন ডিপিএস</a>
        </div>
    </header>

    @if(session()->has('success'))
        <div class="alert alert-success mb-0"><i class="fa-solid fa-circle-check"></i> <span>{{ session()->get('success') }}</span></div>
    @endif
    @if(session()->has('error'))
        <div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ session()->get('error') }}</span></div>
    @endif

    <div class="bm-kpis">
        <div class="bm-kpi bm-c-result">
            <span class="bm-kpi-icon"><i class="fa-solid fa-piggy-bank" aria-hidden="true"></i></span>
            <div class="bm-kpi-body"><span class="bm-kpi-label">চলমান ডিপিএস</span><span class="bm-kpi-value">{{ $bn($running->count()) }}টি</span><span class="bm-kpi-hint">মাসিক কিস্তি মোট {{ BnFormat::taka($running->sum(fn ($d) => (float) $d->monthly_amount)) }}</span></div>
        </div>
        <div class="bm-kpi bm-c-teacher">
            <span class="bm-kpi-icon"><i class="fa-solid fa-hourglass-half" aria-hidden="true"></i></span>
            <div class="bm-kpi-body"><span class="bm-kpi-label">৩ মাসে মেয়াদপূর্তি</span><span class="bm-kpi-value">{{ $bn($soon->count()) }}টি</span><span class="bm-kpi-hint">{{ $soon->isNotEmpty() ? 'প্রথমটি ' . BnFormat::dayMonth($soon->first()->maturity_date) : 'আপাতত নেই' }}</span></div>
        </div>
        <div class="bm-kpi bm-c-staff">
            <span class="bm-kpi-icon"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></span>
            <div class="bm-kpi-body"><span class="bm-kpi-label">মেয়াদ শেষ, বন্ধ বাকি</span><span class="bm-kpi-value">{{ $bn($overdue->count()) }}টি</span><span class="bm-kpi-hint">মেয়াদপূর্তি পেজ থেকে বন্ধ করুন</span></div>
        </div>
        <div class="bm-kpi bm-c-system">
            <span class="bm-kpi-icon"><i class="fa-solid fa-box-archive" aria-hidden="true"></i></span>
            <div class="bm-kpi-body"><span class="bm-kpi-label">বন্ধ হয়েছে</span><span class="bm-kpi-value">{{ $bn($closedCount) }}টি</span><span class="bm-kpi-hint">মেয়াদপূর্ণ বা ভাঙানো</span></div>
        </div>
    </div>

    <section class="bm-panel">
        <div class="bm-panel-head bm-c-result">
            <span class="bm-card-icon"><i class="fa-solid fa-list" aria-hidden="true"></i></span>
            <h2>সব ডিপিএস</h2>
            <nav class="bm-type-filter" aria-label="অবস্থা অনুযায়ী দেখুন">
                <a href="{{ route('dpsList') }}" class="bm-filter-link {{ !$status ? 'is-active' : '' }}">সব <span>{{ $bn($all->count()) }}</span></a>
                @foreach(DpsAccount::STATUSES as $key => [$label])
                    @php $c = $all->where('status', $key)->count(); @endphp
                    @if($c > 0 || $key === 'running')
                        <a href="{{ route('dpsList', ['status' => $key]) }}" class="bm-filter-link {{ $status === $key ? 'is-active' : '' }}">{{ $label }} <span>{{ $bn($c) }}</span></a>
                    @endif
                @endforeach
            </nav>
        </div>
        <div class="bm-panel-body">
            @if($all->isEmpty())
                <div class="bm-empty-state">
                    <i class="fa-solid fa-piggy-bank" aria-hidden="true"></i>
                    এখনো কোনো ডিপিএস তোলা হয়নি।
                    <div class="mt-3"><a class="bm-btn bm-btn-primary bm-btn-sm" href="{{ route('dpsCreate') }}"><i class="fa-solid fa-circle-plus" aria-hidden="true"></i> প্রথম ডিপিএস তুলুন</a></div>
                </div>
            @else
                <div class="bm-table-wrap">
                    <table class="bm-table datatable" data-order='[[4, "asc"]]'>
                        <thead>
                            <tr>
                                <th scope="col">গ্রাহক</th>
                                <th scope="col">ডিপিএস নম্বর</th>
                                <th scope="col">মাসিক কিস্তি</th>
                                <th scope="col">মেয়াদ</th>
                                <th scope="col">মেয়াদপূর্তি</th>
                                <th scope="col">অবস্থা</th>
                                <th scope="col" class="bm-actions"><span class="visually-hidden">কাজ</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($list as $d)
                                @php
                                    $canEdit = $isSuper || ($d->isRunning() && (int) $d->employee_id === (int) $employee_id);
                                    $late = $d->isRunning() && $d->maturity_date->lt($today);
                                    $monthsLeft = $d->isRunning() && !$late ? (int) $today->diffInMonths($d->maturity_date) : null;
                                @endphp
                                <tr>
                                    <td>
                                        <div class="bm-person">
                                            <span class="bm-avatar bm-c-result" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($d->customer_name), 0, 1)) }}</span>
                                            <span><strong>{{ $d->customer_name }}</strong>@if($d->customer_mobile)<small>{{ $d->customer_mobile }}</small>@endif</span>
                                        </div>
                                    </td>
                                    <td><span class="bm-mono">{{ BnFormat::accountNo($d->dps_number) }}</span></td>
                                    <td data-order="{{ (float) $d->monthly_amount }}"><strong>{{ BnFormat::taka($d->monthly_amount) }}</strong></td>
                                    <td data-order="{{ $d->term_months }}">{{ $d->termLabel() }}</td>
                                    <td data-order="{{ $d->maturity_date->timestamp }}">
                                        {{ BnFormat::dayMonth($d->maturity_date) }}
                                        @if($late)
                                            <small class="d-block bm-text-danger">মেয়াদ শেষ, বন্ধ বাকি</small>
                                        @elseif($monthsLeft !== null)
                                            <small class="d-block text-muted">{{ $monthsLeft > 0 ? 'আর ' . $bn($monthsLeft) . ' মাস' : 'এই মাসেই' }}</small>
                                        @endif
                                    </td>
                                    <td><span class="bm-tag bm-c-{{ $d->statusPalette() }}">{{ $d->statusLabel() }}</span></td>
                                    <td class="bm-actions">
                                        <a href="{{ route('dpsShow', ['id' => $d->id]) }}" class="bm-icon-btn" aria-label="{{ $d->customer_name }} — বিস্তারিত ও কার্ড" title="বিস্তারিত ও কার্ড"><i class="fa-solid fa-id-card" aria-hidden="true"></i></a>
                                        @if($canEdit)
                                            <a href="{{ route('dpsEdit', ['id' => $d->id]) }}" class="bm-icon-btn" aria-label="{{ $d->customer_name }} — পরিবর্তন" title="পরিবর্তন"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>
</div>
@endsection
