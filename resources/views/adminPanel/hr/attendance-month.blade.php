@extends('adminPanel.include')
@section('calculasTitle') মাসিক হাজিরা @endsection
@section('calculasBody')
@php
    use App\Support\BnFormat;
    $bn = fn ($x) => BnFormat::digits($x);
    $today = \Carbon\Carbon::today();
    $days = [];
    for ($d = $start->copy(); $d->lte($end); $d->addDay()) { $days[] = $d->copy(); }
    $wd = ['রবি', 'সোম', 'মঙ্গল', 'বুধ', 'বৃহ', 'শুক্র', 'শনি'];
    $cell = ['present' => ['উ', 'finance'], 'late' => ['দে', 'warn'], 'absent' => ['অ', 'danger'], 'leave' => ['ছু', 'student']];
    $prev = $start->copy()->subMonth()->format('Y-m');
    $next = $start->copy()->addMonth()->format('Y-m');
    $lastDay = $end->copy()->min($today);
@endphp

<div class="bm-page bm-c-student">
    @include('adminPanel.hr._tabs')

    <header class="bm-page-head noprint">
        <span class="bm-head-icon"><i class="fa-solid fa-table-cells" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>মাসিক হাজিরার ছক</h1>
            <p>পুরো মাসে কে কবে এসেছেন, দেরি করেছেন বা ছুটিতে ছিলেন, এক নজরে। এই হিসাব থেকেই বেতনের কাটা বের হয়।</p>
        </div>
        <form method="GET" action="{{ route('hrAttendanceMonth') }}" class="bm-date-bar">
            <a class="bm-icon-btn" href="{{ route('hrAttendanceMonth', ['month' => $prev]) }}" aria-label="আগের মাস">‹</a>
            <label class="bm-date-pick"><i class="fa-solid fa-calendar" aria-hidden="true"></i>
                <input type="month" name="month" value="{{ $month }}" max="{{ date('Y-m') }}" onchange="this.form.submit()" aria-label="মাস">
            </label>
            <a class="bm-icon-btn" href="{{ route('hrAttendanceMonth', ['month' => $next]) }}" aria-label="পরের মাস" @if($start->copy()->addMonth()->gt($today)) aria-disabled="true" tabindex="-1" style="opacity:.4;pointer-events:none" @endif>›</a>
            <button type="button" class="bm-btn bm-btn-ghost bm-btn-sm" onclick="window.print()"><i class="fa-solid fa-print" aria-hidden="true"></i> প্রিন্ট</button>
        </form>
    </header>

    <section class="bm-panel bm-print-area">
        <div class="bm-panel-head bm-c-student">
            <span class="bm-card-icon"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i></span>
            <h2>{{ BnFormat::monthYear($start) }} — হাজিরার ছক{{ $start->isCurrentMonth() ? ' (' . $bn($today->day) . ' তারিখ পর্যন্ত)' : '' }}</h2>
        </div>
        <div class="bm-panel-body">
            @if($staff->isEmpty())
                <div class="bm-empty-state"><i class="fa-solid fa-user-group" aria-hidden="true"></i>সক্রিয় কোনো কর্মী নেই।</div>
            @else
                <div class="bm-table-wrap">
                    <table class="bm-month-grid">
                        <thead>
                            <tr>
                                <th scope="col" class="bm-mg-name">কর্মী</th>
                                @foreach($days as $d)
                                    @php $off = \App\Support\OfficeHours::isOffDay($d, $hours); @endphp
                                    <th scope="col" class="{{ $off ? 'is-off' : '' }}"><span>{{ $bn($d->day) }}</span><small>{{ $wd[$d->dayOfWeek] }}</small></th>
                                @endforeach
                                <th scope="col" class="bm-mg-sum bm-c-finance">উপস্থিত</th>
                                <th scope="col" class="bm-mg-sum bm-c-warn">দেরি</th>
                                <th scope="col" class="bm-mg-sum bm-c-danger">অনুপ.</th>
                                <th scope="col" class="bm-mg-sum bm-c-student">ছুটি</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($staff as $s)
                                @php $mine = $recs->get($s->id, collect()); $cnt = ['present' => 0, 'late' => 0, 'absent' => 0, 'leave' => 0]; @endphp
                                <tr>
                                    <th scope="row" class="bm-mg-name">{{ $s->full_name }}</th>
                                    @foreach($days as $d)
                                        @php
                                            $key = $d->toDateString();
                                            $r = $mine->get($key);
                                            $off = \App\Support\OfficeHours::isOffDay($d, $hours);
                                            $future = $d->gt($today);
                                            $before = $s->joined_at && $d->lt(\Carbon\Carbon::parse($s->joined_at)->startOfDay());
                                        @endphp
                                        <td class="{{ $off ? 'is-off' : '' }}">
                                            @if($r)
                                                @php [$t, $p] = $cell[$r->status] ?? ['?', 'system']; $cnt[$r->status] = ($cnt[$r->status] ?? 0) + 1; @endphp
                                                <a href="{{ route('hrAttendanceDay', ['date' => $key]) }}" class="bm-mg-cell bm-c-{{ $p }}" title="{{ $s->full_name }} · {{ $d->day }}">{{ $t }}</a>
                                            @elseif($future || $before)
                                                <span class="bm-mg-empty"></span>
                                            @elseif($off)
                                                <span class="bm-mg-off" title="সাপ্তাহিক ছুটি">–</span>
                                            @else
                                                <a href="{{ route('hrAttendanceDay', ['date' => $key]) }}" class="bm-mg-cell bm-mg-miss" title="হাজিরা দেওয়া হয়নি">?</a>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="bm-mg-sum"><strong>{{ $bn($cnt['present']) }}</strong></td>
                                    <td class="bm-mg-sum"><strong>{{ $bn($cnt['late']) }}</strong></td>
                                    <td class="bm-mg-sum"><strong>{{ $bn($cnt['absent']) }}</strong></td>
                                    <td class="bm-mg-sum"><strong>{{ $bn($cnt['leave']) }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="bm-mg-legend">
                    <span><i class="bm-mg-cell bm-c-finance">উ</i> উপস্থিত</span>
                    <span><i class="bm-mg-cell bm-c-warn">দে</i> দেরি</span>
                    <span><i class="bm-mg-cell bm-c-danger">অ</i> অনুপস্থিত</span>
                    <span><i class="bm-mg-cell bm-c-student">ছু</i> ছুটি</span>
                    <span><i class="bm-mg-cell bm-mg-miss">?</i> হাজিরা দেওয়া হয়নি</span>
                    <span><i class="bm-mg-off">–</i> সাপ্তাহিক ছুটি</span>
                    <span class="bm-help m-0 noprint">যেকোনো ঘরে চাপ দিলে সেদিনের হাজিরা খুলবে।</span>
                </div>
            @endif
        </div>
    </section>
</div>
@endsection
