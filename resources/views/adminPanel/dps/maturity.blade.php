@extends('adminPanel.include')
@section('calculasTitle') মেয়াদপূর্তি ও বন্ধ @endsection
@section('calculasBody')
@php
    use App\Support\BnFormat;
    $bn = fn ($v) => BnFormat::digits($v);
    $today = now()->startOfDay();
    $tabs = [
        'upcoming' => ['আগামী ৩ মাসে মেয়াদপূর্তি', $upcoming, 'fa-hourglass-half'],
        'overdue' => ['মেয়াদ শেষ, বন্ধ বাকি', $overdue, 'fa-triangle-exclamation'],
        'closed' => ['বন্ধ হয়েছে', $closed, 'fa-box-archive'],
    ];
    $rows = $tabs[$tab][1];
@endphp

<div class="bm-page bm-c-teacher">
    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid fa-flag-checkered" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>মেয়াদপূর্তি ও বন্ধ</h1>
            <p>কোন ডিপিএসের মেয়াদ শিগগির শেষ হচ্ছে, কোনটার মেয়াদ শেষ হলেও বন্ধ করা হয়নি, আর কোনগুলো বন্ধ হয়েছে।</p>
        </div>
        <div class="bm-head-actions">
            <a href="{{ route('dpsList') }}" class="bm-btn bm-btn-ghost bm-btn-sm"><i class="fa-solid fa-list-check" aria-hidden="true"></i> ডিপিএস তালিকা</a>
        </div>
    </header>

    @if(session()->has('success'))
        <div class="alert alert-success mb-0"><i class="fa-solid fa-circle-check"></i> <span>{{ session()->get('success') }}</span></div>
    @endif

    <div class="bm-kpis">
        <div class="bm-kpi bm-c-teacher">
            <span class="bm-kpi-icon"><i class="fa-solid fa-hourglass-half" aria-hidden="true"></i></span>
            <div class="bm-kpi-body"><span class="bm-kpi-label">আগামী ৩ মাসে</span><span class="bm-kpi-value">{{ $bn($upcoming->count()) }}টি</span><span class="bm-kpi-hint">{{ $upcoming->isNotEmpty() ? 'প্রথমটি ' . BnFormat::dayMonth($upcoming->first()->maturity_date) : 'আপাতত নেই' }}</span></div>
        </div>
        <div class="bm-kpi bm-c-staff">
            <span class="bm-kpi-icon"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></span>
            <div class="bm-kpi-body"><span class="bm-kpi-label">মেয়াদ শেষ, বন্ধ বাকি</span><span class="bm-kpi-value">{{ $bn($overdue->count()) }}টি</span><span class="bm-kpi-hint">টাকা তোলা হলে বন্ধ করুন</span></div>
        </div>
        <div class="bm-kpi bm-c-finance">
            <span class="bm-kpi-icon"><i class="fa-solid fa-flag-checkered" aria-hidden="true"></i></span>
            <div class="bm-kpi-body"><span class="bm-kpi-label">এ বছর মেয়াদপূর্ণ</span><span class="bm-kpi-value">{{ $bn($closed->where('status', 'matured')->filter(fn ($d) => $d->closed_on?->isSameYear($today))->count()) }}টি</span><span class="bm-kpi-hint">বন্ধ করা হয়েছে</span></div>
        </div>
        <div class="bm-kpi bm-c-result">
            <span class="bm-kpi-icon"><i class="fa-solid fa-scissors" aria-hidden="true"></i></span>
            <div class="bm-kpi-body"><span class="bm-kpi-label">এ বছর ভাঙানো</span><span class="bm-kpi-value">{{ $bn($closed->where('status', 'encashed')->filter(fn ($d) => $d->closed_on?->isSameYear($today))->count()) }}টি</span><span class="bm-kpi-hint">মেয়াদের আগে তোলা</span></div>
        </div>
    </div>

    <section class="bm-panel">
        <div class="bm-panel-head bm-c-teacher">
            <span class="bm-card-icon"><i class="fa-solid {{ $tabs[$tab][2] }}" aria-hidden="true"></i></span>
            <h2>{{ $tabs[$tab][0] }}</h2>
            <nav class="bm-type-filter" aria-label="তালিকা বাছাই">
                @foreach($tabs as $key => [$label, $items])
                    <a href="{{ route('dpsMaturity', ['tab' => $key]) }}" class="bm-filter-link {{ $tab === $key ? 'is-active' : '' }}" @if($tab === $key) aria-current="page" @endif>{{ $label }} <span>{{ $bn($items->count()) }}</span></a>
                @endforeach
            </nav>
        </div>
        <div class="bm-panel-body">
            @if($rows->isEmpty())
                <div class="bm-empty-state"><i class="fa-solid {{ $tabs[$tab][2] }}" aria-hidden="true"></i> এই তালিকায় এখন কোনো ডিপিএস নেই।</div>
            @else
                <div class="bm-table-wrap">
                    <table class="bm-table">
                        <thead>
                            <tr>
                                <th scope="col">গ্রাহক</th>
                                <th scope="col">ডিপিএস নম্বর</th>
                                <th scope="col">মাসিক কিস্তি</th>
                                @if($tab === 'closed')
                                    <th scope="col">অবস্থা</th>
                                    <th scope="col">বন্ধের তারিখ</th>
                                    <th scope="col">গ্রাহক পেলেন</th>
                                @else
                                    <th scope="col">মেয়াদপূর্তি</th>
                                    <th scope="col">{{ $tab === 'overdue' ? 'পেরিয়েছে' : 'বাকি' }}</th>
                                    <th scope="col">মেয়াদপূর্তিতে পাবেন</th>
                                @endif
                                <th scope="col" class="bm-actions"><span class="visually-hidden">কাজ</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rows as $d)
                                @php $days = (int) $today->diffInDays($d->maturity_date, false); @endphp
                                <tr>
                                    <td>
                                        <div class="bm-person">
                                            <span class="bm-avatar bm-c-teacher" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($d->customer_name), 0, 1)) }}</span>
                                            <span><strong>{{ $d->customer_name }}</strong>@if($d->customer_mobile)<small><a class="bm-tel" href="tel:{{ $d->customer_mobile }}">{{ $d->customer_mobile }}</a></small>@endif</span>
                                        </div>
                                    </td>
                                    <td><span class="bm-mono">{{ BnFormat::accountNo($d->dps_number) }}</span></td>
                                    <td>{{ BnFormat::taka($d->monthly_amount) }} <small class="d-block text-muted">{{ $d->termLabel() }}</small></td>
                                    @if($tab === 'closed')
                                        <td><span class="bm-tag bm-c-{{ $d->statusPalette() }}">{{ $d->statusLabel() }}</span></td>
                                        <td>{{ BnFormat::dayMonth($d->closed_on) }}</td>
                                        <td>{{ $d->payout_amount ? BnFormat::taka($d->payout_amount) : '—' }}@if($d->cash_entry_id)<small class="d-block text-muted">নগদে দেওয়া</small>@endif</td>
                                    @else
                                        <td><strong>{{ BnFormat::dayMonth($d->maturity_date) }}</strong></td>
                                        <td><span class="bm-tag {{ $tab === 'overdue' ? 'bm-c-staff' : 'bm-c-teacher' }}">{{ $bn(abs($days)) }} দিন</span></td>
                                        <td>{{ $d->maturity_amount ? BnFormat::taka($d->maturity_amount) : '—' }}</td>
                                    @endif
                                    <td class="bm-actions">
                                        <a href="{{ route('dpsShow', ['id' => $d->id]) }}{{ $d->isRunning() ? '#close' : '' }}" class="bm-btn bm-btn-ghost bm-btn-sm">
                                            @if($d->isRunning())<i class="fa-solid fa-flag-checkered" aria-hidden="true"></i> বন্ধ করুন @else<i class="fa-solid fa-eye" aria-hidden="true"></i> দেখুন @endif
                                        </a>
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
