@extends('adminPanel.include')
@section('calculasTitle') কর্মী তালিকা @endsection
@section('calculasBody')
@php
    use App\Support\BnFormat;
    $bn = fn ($v) => BnFormat::digits($v);
    $active = $all->where('status', 'active');
    $presentToday = $active->filter(fn ($s) => in_array($todayMap->get($s->id)?->status, ['present', 'late'], true))->count();
    $lateToday = $active->filter(fn ($s) => $todayMap->get($s->id)?->status === 'late')->count();
    $notYet = $active->filter(fn ($s) => !$todayMap->has($s->id))->count();
    $selfCount = $active->filter(fn ($s) => $s->can_login && $s->attendance_access)->count();
    $statusMap = ['present' => ['উপস্থিত', 'finance'], 'late' => ['দেরি', 'warn'], 'absent' => ['অনুপস্থিত', 'danger'], 'leave' => ['ছুটি', 'student']];
@endphp

<div class="bm-page bm-c-staff">
    @include('adminPanel.hr._tabs')

    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid fa-user-group" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>কর্মী তালিকা</h1>
            <p>আউটলেটের সব কর্মী, তাঁদের বেতন, আজকের হাজিরা আর লগইনের অবস্থা।</p>
        </div>
        <div class="bm-head-actions">
            <a class="bm-btn bm-btn-primary bm-btn-sm" href="{{ route('hrEmployeeCreate') }}"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> নতুন কর্মী</a>
        </div>
    </header>

    @if(session()->has('success'))
        <div class="alert alert-success mb-0"><i class="fa-solid fa-circle-check"></i> <span>{{ session('success') }}</span></div>
    @endif
    @if(session()->has('error'))
        <div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ session('error') }}</span></div>
    @endif

    <div class="bm-kpis">
        <div class="bm-kpi bm-c-staff">
            <span class="bm-kpi-icon"><i class="fa-solid fa-users" aria-hidden="true"></i></span>
            <div class="bm-kpi-body"><span class="bm-kpi-label">মোট কর্মী</span><span class="bm-kpi-value">{{ $bn($active->count()) }} জন</span><span class="bm-kpi-hint">সক্রিয়{{ $all->count() > $active->count() ? ' · নিষ্ক্রিয় ' . $bn($all->count() - $active->count()) . ' জন' : '' }}</span></div>
        </div>
        <div class="bm-kpi bm-c-finance">
            <span class="bm-kpi-icon"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i></span>
            <div class="bm-kpi-body"><span class="bm-kpi-label">আজ উপস্থিত</span><span class="bm-kpi-value">{{ $bn($presentToday) }} / {{ $bn($active->count()) }}</span><span class="bm-kpi-hint">{{ $lateToday ? $bn($lateToday) . ' জন দেরিতে' : 'কেউ দেরি করেননি' }}{{ $notYet ? ', ' . $bn($notYet) . ' জন বাকি' : '' }}</span></div>
        </div>
        <div class="bm-kpi bm-c-student">
            <span class="bm-kpi-icon"><i class="fa-solid fa-sack-dollar" aria-hidden="true"></i></span>
            <div class="bm-kpi-body"><span class="bm-kpi-label">মাসিক বেতন (মূল + ভাতা)</span><span class="bm-kpi-value">{{ BnFormat::taka($active->sum(fn ($s) => (float) $s->basic_salary + (float) $s->monthly_allowance)) }}</span><span class="bm-kpi-hint">সক্রিয় কর্মীদের মোট</span></div>
        </div>
        <div class="bm-kpi bm-c-teacher">
            <span class="bm-kpi-icon"><i class="fa-solid fa-desktop" aria-hidden="true"></i></span>
            <div class="bm-kpi-body"><span class="bm-kpi-label">নিজে হাজিরা দেন</span><span class="bm-kpi-value">{{ $bn($selfCount) }} জন</span><span class="bm-kpi-hint">লগইন ও হাজিরার অনুমতি চালু</span></div>
        </div>
    </div>

    <section class="bm-panel">
        <div class="bm-panel-head bm-c-staff">
            <span class="bm-card-icon"><i class="fa-solid fa-list" aria-hidden="true"></i></span>
            <h2>সব কর্মী</h2>
            <nav class="bm-type-filter" aria-label="অবস্থা অনুযায়ী দেখুন">
                <a href="{{ route('hrEmployeeIndex') }}" class="bm-filter-link {{ $filter === 'active' ? 'is-active' : '' }}">সক্রিয় <span>{{ $bn($active->count()) }}</span></a>
                <a href="{{ route('hrEmployeeIndex', ['state' => 'inactive']) }}" class="bm-filter-link {{ $filter === 'inactive' ? 'is-active' : '' }}">নিষ্ক্রিয় <span>{{ $bn($all->count() - $active->count()) }}</span></a>
                <a href="{{ route('hrEmployeeIndex', ['state' => 'all']) }}" class="bm-filter-link {{ $filter === 'all' ? 'is-active' : '' }}">সব <span>{{ $bn($all->count()) }}</span></a>
            </nav>
        </div>
        <div class="bm-panel-body">
            @if($list->isEmpty())
                <div class="bm-empty-state">
                    <i class="fa-solid fa-user-group" aria-hidden="true"></i>
                    {{ $all->isEmpty() ? 'এখনো কোনো কর্মী যোগ করা হয়নি।' : 'এই ভাগে কোনো কর্মী নেই।' }}
                    @if($all->isEmpty())
                        <div class="mt-3"><a class="bm-btn bm-btn-primary bm-btn-sm" href="{{ route('hrEmployeeCreate') }}"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> প্রথম কর্মী যোগ করুন</a></div>
                    @endif
                </div>
            @else
                <div class="bm-table-wrap">
                    <table class="bm-table datatable" data-order='[[0, "asc"]]'>
                        <thead>
                            <tr>
                                <th scope="col">কর্মী</th>
                                <th scope="col">পদ ও বিভাগ</th>
                                <th scope="col">মোবাইল</th>
                                <th scope="col">যোগদান</th>
                                <th scope="col">মাসিক বেতন</th>
                                <th scope="col">আজকের হাজিরা</th>
                                <th scope="col">লগইন</th>
                                <th scope="col" class="bm-actions"><span class="visually-hidden">কাজ</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($list as $s)
                                @php
                                    $t = $todayMap->get($s->id);
                                    [$tl, $tp] = $t ? $statusMap[$t->status] : ['এখনো দেয়নি', 'system'];
                                    $inTime = $t && $t->check_in_time ? BnFormat::digits(substr($t->check_in_time, 0, 5)) : null;
                                @endphp
                                <tr>
                                    <td data-order="{{ $s->full_name }}">
                                        <div class="bm-person">
                                            @if($s->avatar_path && file_exists(public_path($s->avatar_path)))
                                                <img class="bm-avatar-img" src="{{ asset('public/' . $s->avatar_path) }}" alt="" width="36" height="36">
                                            @else
                                                <span class="bm-avatar bm-c-staff" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($s->full_name), 0, 1)) }}</span>
                                            @endif
                                            <span><strong>{{ $s->full_name }}</strong><small class="bm-mono">{{ $s->employee_code }}</small></span>
                                        </div>
                                    </td>
                                    <td>{{ $s->designation ?: '—' }}@if($s->department)<small class="d-block text-muted">{{ $s->department }}</small>@endif</td>
                                    <td>@if($s->mobile)<a class="bm-tel bm-mono" href="tel:{{ $s->mobile }}">{{ $s->mobile }}</a>@else — @endif</td>
                                    <td data-order="{{ $s->joined_at }}">{{ $s->joined_at ? BnFormat::dayMonth(\Carbon\Carbon::parse($s->joined_at)) : '—' }}</td>
                                    <td data-order="{{ (float) $s->basic_salary }}"><strong>{{ BnFormat::taka($s->basic_salary) }}</strong>@if((float) $s->monthly_allowance > 0)<small class="d-block text-muted">ভাতা {{ BnFormat::taka($s->monthly_allowance) }}</small>@endif</td>
                                    <td>
                                        @if($s->status === 'active')
                                            <span class="bm-tag bm-c-{{ $tp }}">{{ $tl }}{{ $inTime ? ' · ' . $inTime : '' }}</span>
                                        @else
                                            <span class="bm-tag bm-c-system">নিষ্ক্রিয়</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($s->can_login)
                                            <span class="bm-tag bm-c-finance">চালু</span>
                                            @if($s->device_bound_at)<small class="d-block text-muted"><i class="fa-solid fa-desktop" aria-hidden="true"></i> কম্পিউটার যুক্ত</small>@endif
                                        @else
                                            <span class="bm-tag bm-c-system">বন্ধ</span>
                                        @endif
                                    </td>
                                    <td class="bm-actions">
                                        <a href="{{ route('hrEmployeeEdit', ['id' => $s->id]) }}" class="bm-icon-btn" aria-label="{{ $s->full_name }} — পরিবর্তন" title="পরিবর্তন"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
                                        <a href="{{ route('hrEmployeeIdCardPreview', ['id' => $s->id]) }}" class="bm-icon-btn" aria-label="{{ $s->full_name }} — আইডি কার্ড" title="আইডি কার্ড"><i class="fa-solid fa-id-card" aria-hidden="true"></i></a>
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
