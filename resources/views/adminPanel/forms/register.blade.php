@extends('adminPanel.include')
@section('calculasTitle') ফর্ম রেজিস্টার @endsection
@section('calculasBody')
@php
    use App\Support\BnFormat;
    use App\Models\AccountForm;
    $bn = fn ($v) => BnFormat::digits($v);
    $byType = $monthForms->groupBy('form_type')->map->count();
    $typeParts = collect(AccountForm::TYPES)->map(fn ($t, $k) => ($byType[$k] ?? 0) ? explode(' — ', $t[0])[0] . ' ' . $bn($byType[$k]) : null)->filter()->unique()->implode(' · ');
    $atmCount = ($byType['atm_new'] ?? 0) + ($byType['atm_replace'] ?? 0);
    $toSend = $open->where('status', 'printed')->count();
    $waiting = $open->where('status', 'arrived');
    $urgent = $waiting->filter(fn ($f) => ($d = $f->chequeDaysLeft()) !== null && $d <= 15)->count();
    $doneMonth = $monthForms->where('status', 'done')->count();
    $states = ['open' => 'চলমান ' . $bn($open->count()), 'tosend' => 'ব্যাংকে পাঠানো বাকি ' . $bn($toSend), 'waiting' => 'এসেছে, নেননি ' . $bn($waiting->count()), 'done' => 'সম্পন্ন / বাতিল', 'all' => 'এ মাসের সব'];
    $q = fn ($over) => route('accountFormRegister', array_filter(array_merge(['state' => $state, 'type' => $type, 'month' => $month], $over), fn ($v) => $v !== null && $v !== ''));
    $prevMonth = $monthStart->copy()->subMonthNoOverflow()->format('Y-m');
    $nextMonth = $monthStart->copy()->addMonthNoOverflow()->format('Y-m');
@endphp
<div class="bm-page bm-c-finance">
    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid fa-clipboard-list" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>ফর্ম রেজিস্টার</h1>
            <p>সব গ্রাহকের ফর্ম এক জায়গায়: কী প্রিন্ট হলো, ব্যাংকে গেল কিনা, কার্ড বা চেক বই এলো কিনা, গ্রাহক নিলেন কিনা।</p>
        </div>
        <div class="bm-head-actions">
            <a class="bm-icon-btn" href="{{ $q(['month' => $prevMonth]) }}" aria-label="আগের মাস"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></a>
            <span class="bm-chip"><i class="fa-regular fa-calendar" aria-hidden="true"></i> {{ BnFormat::monthYear($monthStart) }}</span>
            <a class="bm-icon-btn" href="{{ $q(['month' => $nextMonth]) }}" aria-label="পরের মাস"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
        </div>
    </header>

    @if(session()->has('success'))
        <div class="alert alert-success mb-0"><i class="fa-solid fa-circle-check"></i> <span>{{ session()->get('success') }}</span></div>
    @endif
    @if(session()->has('error'))
        <div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ session()->get('error') }}</span></div>
    @endif

    <div class="bm-kpis">
        <div class="bm-kpi bm-c-student">
            <span class="bm-kpi-icon"><i class="fa-solid fa-print" aria-hidden="true"></i></span>
            <div class="bm-kpi-body"><span class="bm-kpi-label">{{ BnFormat::monthYear($monthStart) }}-এ প্রিন্ট</span><span class="bm-kpi-value">{{ $bn($monthForms->count()) }}টি</span><span class="bm-kpi-hint">{{ $typeParts ?: 'এ মাসে কোনো ফর্ম নেই' }}</span></div>
        </div>
        <div class="bm-kpi bm-c-teacher">
            <span class="bm-kpi-icon"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i></span>
            <div class="bm-kpi-body"><span class="bm-kpi-label">ব্যাংকে পাঠানো বাকি</span><span class="bm-kpi-value">{{ $bn($toSend) }}টি</span><span class="bm-kpi-hint">প্রিন্ট হয়েছে, এখনো পাঠানো হয়নি</span></div>
        </div>
        <div class="bm-kpi bm-c-staff">
            <span class="bm-kpi-icon"><i class="fa-solid fa-box-open" aria-hidden="true"></i></span>
            <div class="bm-kpi-body"><span class="bm-kpi-label">এসেছে, গ্রাহক নেননি</span><span class="bm-kpi-value">{{ $bn($waiting->count()) }}টি</span><span class="bm-kpi-hint">{{ $urgent ? $bn($urgent) . 'টি চেক বইয়ের সময় ফুরিয়ে আসছে' : 'সময়সীমা নিয়ে চিন্তা নেই' }}</span></div>
        </div>
        <div class="bm-kpi bm-c-finance">
            <span class="bm-kpi-icon"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></span>
            <div class="bm-kpi-body"><span class="bm-kpi-label">এ মাসে সম্পন্ন</span><span class="bm-kpi-value">{{ $bn($doneMonth) }}টি</span><span class="bm-kpi-hint">গ্রাহক নিয়েছেন বা চালু হয়েছে</span></div>
        </div>
    </div>

    <section class="bm-panel">
        <div class="bm-panel-head bm-c-finance">
            <span class="bm-card-icon"><i class="fa-solid fa-list" aria-hidden="true"></i></span>
            <h2>ফর্মের তালিকা</h2>
        </div>
        <div class="bm-panel-body">
            <div class="bm-filter-rows">
                <nav class="bm-type-filter" aria-label="ফর্মের ধরন">
                    <a href="{{ $q(['type' => null]) }}" class="bm-filter-link {{ !$type ? 'is-active' : '' }}">সব ফর্ম</a>
                    @foreach(AccountForm::TYPES as $key => [$label])
                        <a href="{{ $q(['type' => $key]) }}" class="bm-filter-link {{ $type === $key ? 'is-active' : '' }}">{{ $label }}</a>
                    @endforeach
                </nav>
                <nav class="bm-type-filter" aria-label="অবস্থা">
                    @foreach($states as $key => $label)
                        <a href="{{ $q(['state' => $key]) }}" class="bm-filter-link {{ $state === $key ? 'is-active' : '' }}">{{ $label }}</a>
                    @endforeach
                </nav>
            </div>
            @if($forms->isEmpty())
                <div class="bm-empty-state"><i class="fa-solid fa-clipboard-check" aria-hidden="true"></i> এই তালিকায় এখন কোনো ফর্ম নেই।</div>
            @else
                @include('adminPanel.forms.partials.table', ['forms' => $forms])
            @endif
            <p class="bm-help mt-3 mb-0">চলমান তালিকায় সব মাসের বাকি কাজ দেখায়; "সম্পন্ন" আর "এ মাসের সব" বাছাই করা মাস অনুযায়ী। চেক বই এসে পড়ে থাকলে ৩ মাস পর ব্যাংক নষ্ট করে দেয়, তাই ১৫ দিনের কম বাকি থাকলে লাল দেখাবে।</p>
        </div>
    </section>
</div>
@endsection
