@extends('adminPanel.include')
@section('calculasTitle') সেবা আবেদন ও রেমিট্যান্স @endsection
@section('calculasBody')
@php
    use App\Support\BnFormat;
    $bn = fn ($v) => BnFormat::digits($v);
@endphp
<div class="bm-page bm-c-teacher">
    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>সেবা আবেদন ও রেমিট্যান্স</h1>
            <p>গ্রাহকের আবেদন ফর্ম ও রেমিট্যান্স পেমেন্ট ফর্ম — এক জায়গায় ভরুন, প্রিন্ট করুন, হিসাব রাখুন।</p>
        </div>
        @if($admin)
            <div class="bm-head-actions"><a class="bm-btn bm-btn-ghost bm-btn-sm" href="{{ route('serviceDeskRegister') }}"><i class="fa-solid fa-clipboard-list" aria-hidden="true"></i> রেজিস্টার</a></div>
        @endif
    </header>

    @if(session()->has('success'))<div class="alert alert-success mb-0"><i class="fa-solid fa-circle-check"></i> <span>{{ session('success') }}</span></div>@endif
    @if(session()->has('error'))<div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ session('error') }}</span></div>@endif

    @if($kpi)
    <div class="bm-kpis">
        <div class="bm-kpi bm-c-teacher"><span class="bm-kpi-icon"><i class="fa-solid fa-coins" aria-hidden="true"></i></span><div class="bm-kpi-body"><span class="bm-kpi-label">আজকের রেমিট্যান্স</span><span class="bm-kpi-value">{{ BnFormat::taka($kpi['todayRemitSum']) }}</span><span class="bm-kpi-hint">{{ $bn($kpi['todayRemitCount']) }}টি পেমেন্ট</span></div></div>
        <div class="bm-kpi bm-c-warn"><span class="bm-kpi-icon"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></span><div class="bm-kpi-body"><span class="bm-kpi-label">হোল্ডে আছে</span><span class="bm-kpi-value">{{ $bn($kpi['holdCount']) }}টি</span><span class="bm-kpi-hint">{{ BnFormat::taka($kpi['holdSum']) }} · যাচাই বাকি</span></div></div>
        <div class="bm-kpi bm-c-student"><span class="bm-kpi-icon"><i class="fa-solid fa-clock" aria-hidden="true"></i></span><div class="bm-kpi-body"><span class="bm-kpi-label">অপেক্ষমাণ আবেদন</span><span class="bm-kpi-value">{{ $bn($kpi['openService']) }}টি</span><span class="bm-kpi-hint">{{ $bn($kpi['sentService']) }}টি ব্যাংকে পাঠানো, সম্পন্ন হয়নি</span></div></div>
        <div class="bm-kpi bm-c-finance"><span class="bm-kpi-icon"><i class="fa-solid fa-file-lines" aria-hidden="true"></i></span><div class="bm-kpi-body"><span class="bm-kpi-label">এই মাসে সেবা আবেদন</span><span class="bm-kpi-value">{{ $bn($kpi['monthService']) }}টি</span><span class="bm-kpi-hint">{{ $bn($kpi['monthServiceDone']) }}টি সম্পন্ন</span></div></div>
    </div>
    @endif

    <div class="bm-desk-big">
        <a class="bm-desk-card bm-c-teacher" href="{{ route('serviceRequestForm') }}">
            <span class="bm-desk-top"><span class="bm-desk-icon"><i class="fa-solid fa-file-lines" aria-hidden="true"></i></span><span><strong>সেবা আবেদন</strong><small>গ্রাহকের আবেদন ফর্ম — ম্যানেজারের কাছে</small></span></span>
            <ul><li>আঙুলের ছাপ পরিবর্তন</li><li>লেনদেনজনিত সমস্যা</li><li>টিপি পরিবর্তন/সংযোজন</li><li>ডি.পি.এস/এফ.ডি.আর ভাঙানো</li></ul>
            <span class="bm-desk-go">শুরু করুন <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
        </a>
        <a class="bm-desk-card bm-c-system-ind" href="{{ route('remittanceForm') }}">
            <span class="bm-desk-top"><span class="bm-desk-icon"><i class="fa-solid fa-coins" aria-hidden="true"></i></span><span><strong>রেমিট্যান্স পেমেন্ট</strong><small>Customer Payment Request Form</small></span></span>
            <ul><li>প্রাপক ও প্রেরকের তথ্য, আইডি যাচাই</li><li>টাকার অঙ্ক ও কথায় নিজে থেকে</li><li>পরিশোধিত বা হোল্ড চিহ্নিত করা</li></ul>
            <span class="bm-desk-go">শুরু করুন <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
        </a>
    </div>

    @if($kpi)
    <section class="bm-panel">
        <div class="bm-panel-head bm-c-teacher"><span class="bm-card-icon"><i class="fa-solid fa-list" aria-hidden="true"></i></span><h2>সাম্প্রতিক</h2></div>
        <div class="bm-panel-body">
            @if($recent->isEmpty())
                <div class="bm-empty-state"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i> এখনো কোনো আবেদন বা রেমিট্যান্স নেই।</div>
            @else
            <div class="bm-table-wrap"><table class="bm-table">
                <thead><tr><th scope="col">কবে</th><th scope="col">ধরন</th><th scope="col">কার</th><th scope="col">টাকা</th><th scope="col">অবস্থা</th></tr></thead>
                <tbody>
                @foreach($recent as $x)
                    <tr><td class="text-nowrap">{{ BnFormat::dayMonth($x['when']) }}</td><td>{{ $x['kind'] }}</td><td>{{ $x['who'] }}</td><td class="text-nowrap"><strong>{{ $x['amount'] !== null ? BnFormat::taka($x['amount']) : '—' }}</strong></td><td><span class="bm-tag bm-c-{{ $x['tone'] }}">{{ $x['status'] }}</span></td></tr>
                @endforeach
                </tbody>
            </table></div>
            @endif
        </div>
    </section>
    @endif
</div>
@endsection
