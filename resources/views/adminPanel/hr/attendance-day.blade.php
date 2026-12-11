@extends('adminPanel.include')
@section('calculasTitle') দৈনিক হাজিরা @endsection
@section('calculasBody')
@php
    use App\Support\BnFormat;
    use App\Http\Controllers\HrAttendanceController as HA;
    $bn = fn ($x) => BnFormat::digits($x);
    $isToday = $date->isToday();
    $isFuture = $date->isFuture();
    $prev = $date->copy()->subDay()->toDateString();
    $next = $date->copy()->addDay()->toDateString();
    $palette = ['present' => 'finance', 'late' => 'warn', 'absent' => 'danger', 'leave' => 'student'];
    $count = fn ($st) => $staff->filter(fn ($s) => ($records->get($s->id)?->status) === $st)->count();
    $pending = $staff->filter(fn ($s) => !$records->has($s->id))->count();
    $hm = function ($t) use ($bn) { return $t ? substr($t, 0, 5) : ''; };
    $startLabel = $bn(\Carbon\Carbon::createFromFormat('H:i', $hours['start'])->format('g:i')) . ' ' . (\Carbon\Carbon::createFromFormat('H:i', $hours['start'])->format('A') === 'AM' ? 'সকাল' : 'বিকাল');
@endphp

<div class="bm-page bm-c-attendance">
    @include('adminPanel.hr._tabs')

    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>দৈনিক হাজিরা</h1>
            <p>দিন বাছাই করুন, প্রত্যেকের পাশে এক ক্লিকে অবস্থা দিন, তারপর একবারে সংরক্ষণ।</p>
        </div>
        <form method="GET" action="{{ route('hrAttendanceDay') }}" class="bm-date-bar noprint">
            <a class="bm-icon-btn" href="{{ route('hrAttendanceDay', ['date' => $prev]) }}" aria-label="আগের দিন">‹</a>
            <label class="bm-date-pick"><i class="fa-solid fa-calendar" aria-hidden="true"></i>
                <input type="date" name="date" value="{{ $date->toDateString() }}" max="{{ now()->toDateString() }}" onchange="this.form.submit()" aria-label="তারিখ">
            </label>
            <a class="bm-icon-btn" href="{{ route('hrAttendanceDay', ['date' => $next]) }}" aria-label="পরের দিন" @if($date->copy()->addDay()->isFuture()) aria-disabled="true" tabindex="-1" style="opacity:.4;pointer-events:none" @endif>›</a>
            @unless($isToday)<a class="bm-btn bm-btn-ghost bm-btn-sm" href="{{ route('hrAttendanceDay') }}">আজ</a>@endunless
        </form>
    </header>

    @if(session()->has('success'))
        <div class="alert alert-success mb-0"><i class="fa-solid fa-circle-check"></i> <span>{{ session('success') }}</span></div>
    @endif
    @if(session()->has('error'))
        <div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ session('error') }}</span></div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ $errors->first() }}</span></div>
    @endif

    <div class="bm-note">
        <i class="fa-solid fa-clock" aria-hidden="true"></i>
        <span>অফিস শুরু <strong>{{ $startLabel }}</strong>, {{ $bn($hours['lateAfter']) }} মিনিট পর এলে "দেরি" ধরা হয়। কর্মীরা নিজে হাজিরা দিলে সেটাও এখানে দেখা যায়, দরকার হলে বদলাতে পারবেন। সময় বদলাতে <a href="{{ route('serverConfig') }}">সেটিংসে যান</a>।</span>
    </div>

    @if($isOff)
        <div class="bm-note bm-note-warn"><i class="fa-solid fa-mug-hot" aria-hidden="true"></i><span>{{ BnFormat::date($date) }} সাপ্তাহিক ছুটির দিন। দরকার হলে তবুও হাজিরা দিতে পারবেন।</span></div>
    @endif

    <section class="bm-panel">
        <div class="bm-panel-head bm-c-attendance">
            <span class="bm-card-icon"><i class="fa-solid fa-list-check" aria-hidden="true"></i></span>
            <h2>হাজিরা শিট — {{ BnFormat::date($date) }}</h2>
        </div>

        @if($staff->isEmpty())
            <div class="bm-panel-body"><div class="bm-empty-state"><i class="fa-solid fa-user-group" aria-hidden="true"></i>সক্রিয় কোনো কর্মী নেই। <div class="mt-3"><a class="bm-btn bm-btn-primary bm-btn-sm" href="{{ route('hrEmployeeCreate') }}">কর্মী যোগ করুন</a></div></div></div>
        @elseif($isFuture)
            <div class="bm-panel-body"><div class="bm-empty-state"><i class="fa-solid fa-hourglass-start" aria-hidden="true"></i>ভবিষ্যতের তারিখের হাজিরা দেওয়া যায় না।</div></div>
        @else
            <form method="POST" action="{{ route('hrAttendanceDaySave') }}" data-att-form>
                @csrf
                <input type="hidden" name="date" value="{{ $date->toDateString() }}">
                <div class="bm-panel-body">
                    <div class="bm-att-summary">
                        @foreach(HA::STATUSES as $k => $label)
                            <span class="bm-tag bm-c-{{ $palette[$k] }}">{{ $label }} <b data-count="{{ $k }}">{{ $bn($count($k)) }}</b></span>
                        @endforeach
                        <span class="bm-tag bm-c-system">বাকি <b data-count="none">{{ $bn($pending) }}</b></span>
                        <button type="button" class="bm-btn bm-btn-ghost bm-btn-sm ms-auto" data-mark-rest><i class="fa-solid fa-check-double" aria-hidden="true"></i> বাকিদের উপস্থিত ধরুন</button>
                    </div>

                    <div class="bm-table-wrap">
                        <table class="bm-table bm-att-table">
                            <thead><tr><th scope="col">কর্মী</th><th scope="col">অবস্থা</th><th scope="col">আসা</th><th scope="col">যাওয়া</th><th scope="col">নোট</th><th scope="col">কে দিয়েছে</th></tr></thead>
                            <tbody>
                                @foreach($staff as $s)
                                    @php
                                        $r = $records->get($s->id);
                                        $cur = $r->status ?? '';
                                        $oldRow = old('rows.' . $s->id);
                                        if ($oldRow) { $cur = $oldRow['status'] ?? ''; }
                                        $who = !$r ? null : ($r->marked_by ? ($markers[$r->marked_by] ?? 'অ্যাডমিন') : 'নিজে দিয়েছেন');
                                    @endphp
                                    <tr data-row>
                                        <td>
                                            <div class="bm-person">
                                                <span class="bm-avatar bm-c-attendance" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($s->full_name), 0, 1)) }}</span>
                                                <span><strong>{{ $s->full_name }}</strong><small>{{ $s->designation ?: $s->employee_code }}</small></span>
                                            </div>
                                        </td>
                                        <td>
                                            <fieldset class="bm-seg" aria-label="{{ $s->full_name }} — অবস্থা">
                                                @foreach(HA::STATUSES as $k => $label)
                                                    <span class="bm-seg-item bm-c-{{ $palette[$k] }}">
                                                        <input type="radio" name="rows[{{ $s->id }}][status]" id="s{{ $s->id }}-{{ $k }}" value="{{ $k }}" @checked($cur === $k) data-status>
                                                        <label for="s{{ $s->id }}-{{ $k }}">{{ $label }}</label>
                                                    </span>
                                                @endforeach
                                            </fieldset>
                                        </td>
                                        <td><input type="time" class="form-control bm-mono" name="rows[{{ $s->id }}][check_in]" value="{{ $oldRow['check_in'] ?? $hm($r->check_in_time ?? null) }}" aria-label="{{ $s->full_name }} — আসার সময়"></td>
                                        <td><input type="time" class="form-control bm-mono" name="rows[{{ $s->id }}][check_out]" value="{{ $oldRow['check_out'] ?? $hm($r->check_out_time ?? null) }}" aria-label="{{ $s->full_name }} — যাওয়ার সময়"></td>
                                        <td><input type="text" class="form-control" name="rows[{{ $s->id }}][note]" value="{{ $oldRow['note'] ?? ($r->note ?? '') }}" maxlength="255" placeholder="ঐচ্ছিক" aria-label="{{ $s->full_name }} — নোট"></td>
                                        <td>@if($who)<span class="bm-tag bm-c-{{ $r->marked_by ? 'system' : 'student' }}">{{ $who }}</span>@else<span class="bm-tag bm-c-danger">বাকি</span>@endif</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="bm-panel-foot">
                    <button type="submit" class="bm-btn bm-btn-primary"><i class="fa-solid fa-check" aria-hidden="true"></i> সবার হাজিরা সংরক্ষণ</button>
                    <span class="bm-help m-0">একবারেই সবার হাজিরা সংরক্ষণ হবে। পরে বদলালে অডিট লগে থাকবে।</span>
                </div>
            </form>
        @endif
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.querySelector('[data-att-form]');
    if (!form) return;
    var counts = {};
    form.querySelectorAll('[data-count]').forEach(function (el) { counts[el.dataset.count] = el; });
    var bn = function (n) { return String(n).replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }); };
    function refresh() {
        var c = { present: 0, late: 0, absent: 0, leave: 0, none: 0 };
        form.querySelectorAll('[data-row]').forEach(function (row) {
            var sel = row.querySelector('[data-status]:checked');
            c[sel ? sel.value : 'none']++;
        });
        Object.keys(c).forEach(function (k) { if (counts[k]) counts[k].textContent = bn(c[k]); });
    }
    form.addEventListener('change', function (e) { if (e.target.matches('[data-status]')) refresh(); });
    form.querySelector('[data-mark-rest]').addEventListener('click', function () {
        form.querySelectorAll('[data-row]').forEach(function (row) {
            if (!row.querySelector('[data-status]:checked')) row.querySelector('[data-status][value="present"]').checked = true;
        });
        refresh();
    });
});
</script>
@endsection
