@extends('adminPanel.include')
@section('calculasTitle') মাসিক বেতন @endsection
@section('calculasBody')
@php
    use App\Support\BnFormat;
    use App\Support\PayrollCalculator as Calc;
    $bn = fn ($x) => BnFormat::digits($x);
    $tk = fn ($x) => BnFormat::taka($x);
    $monthDate = \Carbon\Carbon::createFromFormat('Y-m', $month);
    $prev = $monthDate->copy()->subMonth()->format('Y-m');
    $next = $monthDate->copy()->addMonth()->format('Y-m');
    $statusMap = ['paid' => ['পরিশোধিত', 'finance'], 'pending' => ['বাকি', 'warn'], 'hold' => ['স্থগিত', 'system']];
    $val = fn ($r, $k) => $r['live'][$k] ?? $r['p']->{$k};
    $sel = $selected;
    $selP = $sel['p'] ?? null;
    $locked = $selP && Calc::isLocked($selP);
@endphp

<div class="bm-page bm-c-warn">
    @include('adminPanel.hr._tabs')

    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid fa-sack-dollar" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>মাসিক বেতন</h1>
            <p>মাস বাছাই করুন, প্রত্যেকের বেতন দেখে ঠিক করুন, দেওয়া হলে "পরিশোধিত" দিন।</p>
        </div>
        <form method="GET" action="{{ route('hrPayroll') }}" class="bm-date-bar">
            <a class="bm-icon-btn" href="{{ route('hrPayroll', ['month' => $prev]) }}" aria-label="আগের মাস">‹</a>
            <label class="bm-date-pick"><i class="fa-solid fa-calendar" aria-hidden="true"></i>
                <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()" aria-label="মাস">
            </label>
            <a class="bm-icon-btn" href="{{ route('hrPayroll', ['month' => $next]) }}" aria-label="পরের মাস">›</a>
            @if($rows->isNotEmpty())<a class="bm-btn bm-btn-ghost bm-btn-sm" href="{{ route('hrPayrollPrint', ['month' => $month]) }}" target="_blank" rel="noopener"><i class="fa-solid fa-print" aria-hidden="true"></i> বেতন শিট প্রিন্ট</a>@endif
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

    @if($missing->isNotEmpty() || $rows->isEmpty())
        <div class="bm-banner bm-c-warn bm-banner-flex">
            <i class="fa-solid fa-sack-dollar" aria-hidden="true"></i>
            <span class="bm-banner-text">
                {{ BnFormat::monthYear($monthDate) }}-এর বেতন {{ $rows->isEmpty() ? 'এখনো তৈরি হয়নি' : $bn($missing->count()) . ' জনের তৈরি হয়নি' }}। একবারে সব কর্মীর খসড়া বানানো যাবে, পরে প্রত্যেকেরটা দেখে ঠিক করবেন।
            </span>
            <form method="POST" action="{{ route('hrPayrollGenerate') }}" class="bm-banner-actions">
                @csrf
                <input type="hidden" name="month" value="{{ $month }}">
                <button type="submit" class="bm-btn bm-btn-primary bm-btn-sm"><i class="fa-solid fa-plus" aria-hidden="true"></i> {{ BnFormat::monthYear($monthDate) }}-এর খসড়া তৈরি</button>
            </form>
        </div>
    @endif

    @if($rows->isNotEmpty())
        <div class="bm-kpis">
            <div class="bm-kpi bm-c-warn"><span class="bm-kpi-icon"><i class="fa-solid fa-sack-dollar" aria-hidden="true"></i></span>
                <div class="bm-kpi-body"><span class="bm-kpi-label">মোট নিট বেতন</span><span class="bm-kpi-value">{{ $tk($totals['net']) }}</span><span class="bm-kpi-hint">{{ $bn($rows->count()) }} জন কর্মী</span></div></div>
            <div class="bm-kpi bm-c-finance"><span class="bm-kpi-icon"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></span>
                <div class="bm-kpi-body"><span class="bm-kpi-label">পরিশোধিত</span><span class="bm-kpi-value">{{ $tk($totals['paid']) }}</span><span class="bm-kpi-hint">{{ $bn($rows->where('p.payment_status', 'paid')->count()) }} জন</span></div></div>
            <div class="bm-kpi bm-c-danger"><span class="bm-kpi-icon"><i class="fa-solid fa-clock" aria-hidden="true"></i></span>
                <div class="bm-kpi-body"><span class="bm-kpi-label">দেওয়া বাকি</span><span class="bm-kpi-value">{{ $tk($totals['due']) }}</span><span class="bm-kpi-hint">{{ $bn($totals['dueCount']) }} জন{{ $totals['holdCount'] ? ' · ' . $bn($totals['holdCount']) . ' জন স্থগিত' : '' }}</span></div></div>
            <div class="bm-kpi bm-c-student"><span class="bm-kpi-icon"><i class="fa-solid fa-hand-holding-heart" aria-hidden="true"></i></span>
                <div class="bm-kpi-body"><span class="bm-kpi-label">হাজিরার কাটা মাফ</span><span class="bm-kpi-value">{{ $tk($totals['waived']) }}</span><span class="bm-kpi-hint">{{ $bn($totals['waivedCount']) }} জনের</span></div></div>
        </div>

        <div class="bm-layout bm-layout-pay">
            <section class="bm-panel">
                <div class="bm-panel-head bm-c-warn"><span class="bm-card-icon"><i class="fa-solid fa-table-list" aria-hidden="true"></i></span><h2>বেতন শিট — {{ BnFormat::monthYear($monthDate) }}</h2></div>
                <div class="bm-panel-body">
                    <div class="bm-table-wrap">
                        <table class="bm-table bm-pay-table">
                            <thead><tr><th scope="col">কর্মী</th><th scope="col" class="text-end">মূল বেতন</th><th scope="col" class="text-end">ভাতা ও বোনাস</th><th scope="col" class="text-end">হাজিরার কাটা</th><th scope="col" class="text-end">অন্যান্য কাটা</th><th scope="col" class="text-end">নিট বেতন</th><th scope="col">অবস্থা</th><th scope="col" class="bm-actions"><span class="visually-hidden">কাজ</span></th></tr></thead>
                            <tbody>
                                @foreach($rows as $r)
                                    @php
                                        $p = $r['p']; $e = $p->employee;
                                        [$sl, $sp] = $statusMap[$p->payment_status] ?? ['বাকি', 'warn'];
                                        $cutMode = $val($r, 'attendance_cut_mode');
                                        $calcCut = (float) $val($r, 'attendance_deduction_calc');
                                        $cut = (float) $val($r, 'attendance_deduction');
                                        $att = $r['live']['att'] ?? ['present' => $p->present_days, 'late' => $p->late_days, 'absent' => $p->absent_days, 'leave' => $p->leave_days, 'unmarked' => 0];
                                        $bits = [];
                                        if ($att['absent']) $bits[] = 'অনুপস্থিত ' . $bn($att['absent']) . ' দিন';
                                        if ($att['late']) $bits[] = 'দেরি ' . $bn($att['late']) . ' দিন';
                                        if ($att['leave']) $bits[] = 'ছুটি ' . $bn($att['leave']) . ' দিন';
                                        $isSel = $selP && $selP->id === $p->id;
                                    @endphp
                                    <tr @class(['is-selected' => $isSel])>
                                        <td><div class="bm-person"><span class="bm-avatar bm-c-warn" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($e->full_name ?? '?'), 0, 1)) }}</span><span><strong>{{ $e->full_name ?? '—' }}</strong><small>{{ $e->designation ?? '' }}</small></span></div></td>
                                        <td class="text-end">{{ $tk($val($r, 'basic_salary')) }}</td>
                                        <td class="text-end">@php $extra = (float) $val($r, 'allowance') + (float) $val($r, 'bonus'); @endphp {{ $extra > 0 ? $tk($extra) : '—' }}</td>
                                        <td class="text-end">
                                            @if($cut > 0)<strong class="bm-text-danger">− {{ $tk($cut) }}</strong>
                                            @elseif($cutMode === 'waive' && $calcCut > 0)<span class="text-muted text-decoration-line-through">{{ $tk($calcCut) }}</span><br><span class="bm-tag bm-c-student">মাফ করা হয়েছে</span>
                                            @else —@endif
                                            <small class="d-block text-muted">{{ $bits ? implode(' · ', $bits) : 'পুরো হাজিরা' }}</small>
                                        </td>
                                        <td class="text-end">@php $oth = (float) $val($r, 'loan') + (float) $val($r, 'other_deduction'); @endphp {{ $oth > 0 ? '− ' . $tk($oth) : '—' }}</td>
                                        <td class="text-end"><strong>{{ $tk($val($r, 'net_salary')) }}</strong></td>
                                        <td><span class="bm-tag bm-c-{{ $sp }}">{{ $sl }}</span></td>
                                        <td class="bm-actions">
                                            <a href="{{ route('hrPayroll', ['month' => $month, 'p' => $p->id]) }}" class="bm-icon-btn" aria-label="{{ $e->full_name ?? '' }} — বেতন সাজান" title="বেতন সাজান"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
                                            <a href="{{ route('hrPayrollSlip', ['id' => $p->id]) }}" class="bm-icon-btn" aria-label="{{ $e->full_name ?? '' }} — পে-স্লিপ" title="পে-স্লিপ"><i class="fa-solid fa-receipt" aria-hidden="true"></i></a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot><tr><th scope="row">মোট {{ $bn($rows->count()) }} জন</th>
                                <td class="text-end">{{ $tk($rows->sum(fn ($r) => (float) $val($r, 'basic_salary'))) }}</td>
                                <td class="text-end">{{ $tk($rows->sum(fn ($r) => (float) $val($r, 'allowance') + (float) $val($r, 'bonus'))) }}</td>
                                <td class="text-end">− {{ $tk($rows->sum(fn ($r) => (float) $val($r, 'attendance_deduction'))) }}</td>
                                <td class="text-end">− {{ $tk($rows->sum(fn ($r) => (float) $val($r, 'loan') + (float) $val($r, 'other_deduction'))) }}</td>
                                <td class="text-end">{{ $tk($totals['net']) }}</td><td></td><td></td></tr></tfoot>
                        </table>
                    </div>
                    <p class="bm-help mb-0">হাজিরার কাটা: অনুপস্থিত ১ দিন = মূল বেতন ÷ ২৬; দেরি = তার চার ভাগের এক; ছুটি = অর্ধেক। প্রত্যেকের জন্য আলাদা করে কাটবেন কিনা ঠিক করতে পারবেন।</p>
                </div>
            </section>

            @if($selP)
                @php
                    $e = $selP->employee;
                    $live = $sel['live'];
                    $att = $live['att'] ?? ['present' => $selP->present_days, 'late' => $selP->late_days, 'absent' => $selP->absent_days, 'leave' => $selP->leave_days, 'unmarked' => 0];
                    $f = fn ($k) => old($k, $live[$k] ?? $selP->{$k});
                    $mode = old('attendance_cut_mode', $live['attendance_cut_mode'] ?? $selP->attendance_cut_mode ?? 'full');
                    $rule = (float) ($live['attendance_deduction_calc'] ?? $selP->attendance_deduction_calc);
                    $customVal = old('attendance_cut_custom', $mode === 'custom' ? (float) ($live['attendance_deduction'] ?? $selP->attendance_deduction) : '');
                    $stat = old('payment_status', $selP->payment_status);
                    $num = fn ($x) => (float) $x ?: '';
                @endphp
                <section class="bm-panel bm-pay-edit" data-pay-edit data-basic="{{ (float) $selP->employee->basic_salary }}" data-rule="{{ $rule }}">
                    <div class="bm-panel-head bm-c-warn"><span class="bm-card-icon"><i class="fa-solid fa-pen" aria-hidden="true"></i></span><h2>বেতন সাজান</h2></div>
                    <div class="bm-panel-body bm-form">
                        <div class="bm-pay-who"><span class="bm-avatar bm-c-warn" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($e->full_name ?? '?'), 0, 1)) }}</span>
                            <span><strong>{{ $e->full_name }}</strong><small>{{ BnFormat::monthYear($monthDate) }} · মূল বেতন {{ $tk($e->basic_salary) }}</small></span></div>

                        <div class="bm-att-boxes">
                            <span class="bm-c-finance"><b>{{ $bn($att['present']) }}</b>উপস্থিত</span>
                            <span class="bm-c-warn"><b>{{ $bn($att['late']) }}</b>দেরি</span>
                            <span class="bm-c-danger"><b>{{ $bn($att['absent']) }}</b>অনুপস্থিত</span>
                            <span class="bm-c-student"><b>{{ $bn($att['leave']) }}</b>ছুটি</span>
                        </div>
                        @if(($att['unmarked'] ?? 0) > 0 && !$locked)
                            <div class="bm-note bm-note-warn"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>{{ $bn($att['unmarked']) }} দিনের হাজিরা এখনো দেওয়া হয়নি। <a href="{{ route('hrAttendanceMonth', ['month' => $month]) }}">মাসিক হাজিরা দেখুন</a> — না দিলে ওই দিনগুলোর জন্য কিছু কাটা হবে না।</span></div>
                        @endif

                        @if($locked)
                            <dl class="bm-dl">
                                <dt>ভাতা</dt><dd>{{ $tk($selP->allowance) }}</dd>
                                <dt>বোনাস / ওভারটাইম</dt><dd>{{ $tk($selP->bonus) }}</dd>
                                <dt>হাজিরার কাটা</dt><dd>{{ $selP->attendance_cut_mode === 'waive' ? 'মাফ করা হয়েছে' : '− ' . $tk($selP->attendance_deduction) }}</dd>
                                <dt>অগ্রিম ফেরত</dt><dd>{{ $tk($selP->loan) }}</dd>
                                <dt>অন্যান্য কাটা</dt><dd>{{ $tk($selP->other_deduction) }}</dd>
                                <dt>নিট বেতন</dt><dd><strong>{{ $tk($selP->net_salary) }}</strong></dd>
                                <dt>দেওয়ার তারিখ</dt><dd>{{ $selP->payment_date ? BnFormat::dayMonth(\Carbon\Carbon::parse($selP->payment_date)) : '—' }}</dd>
                                @if($selP->note)<dt>নোট</dt><dd>{{ $selP->note }}</dd>@endif
                            </dl>
                            <div class="bm-note"><i class="fa-solid fa-lock" aria-hidden="true"></i><span>এই বেতন পরিশোধ হয়ে গেছে, তাই বদলানো যাবে না।</span></div>
                            <div class="d-flex flex-wrap gap-2">
                                <a class="bm-btn bm-btn-ghost bm-btn-sm" href="{{ route('hrPayrollSlip', ['id' => $selP->id]) }}"><i class="fa-solid fa-receipt" aria-hidden="true"></i> পে-স্লিপ</a>
                                <form method="POST" action="{{ route('hrPayrollReopen', ['id' => $selP->id]) }}" onsubmit="return confirm('পরিশোধ বাতিল করবেন? বেতন আবার বাকি হয়ে যাবে।')">@csrf
                                    <button type="submit" class="bm-btn bm-btn-ghost bm-btn-sm bm-btn-danger-ghost"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i> পরিশোধ বাতিল</button></form>
                            </div>
                        @else
                            <form method="POST" action="{{ route('hrPayrollSave') }}" class="bm-form">
                                @csrf
                                <input type="hidden" name="staff_employee_id" value="{{ $selP->staff_employee_id }}">
                                <input type="hidden" name="payroll_month" value="{{ $month }}">

                                <fieldset class="bm-choice-group">
                                    <legend class="bm-label">হাজিরার কাটা <small>নিয়ম অনুযায়ী {{ $tk($rule) }}</small></legend>
                                    <div class="bm-opt-list">
                                        <label class="bm-opt"><input type="radio" name="attendance_cut_mode" value="full" @checked($mode === 'full') data-mode><span><strong>পুরো কাটুন</strong><small>{{ $tk($rule) }} কাটা যাবে</small></span></label>
                                        <label class="bm-opt"><input type="radio" name="attendance_cut_mode" value="waive" @checked($mode === 'waive') data-mode><span><strong>কাটবেন না</strong><small>এ মাসে মাফ, পুরো বেতন পাবেন</small></span></label>
                                        <label class="bm-opt"><input type="radio" name="attendance_cut_mode" value="custom" @checked($mode === 'custom') data-mode><span><strong>অন্য অঙ্ক কাটুন</strong><small>যেমন অর্ধেক মাফ করলে</small></span></label>
                                    </div>
                                    <div data-custom-wrap @if($mode !== 'custom') hidden @endif class="mt-2">
                                        <label class="bm-label" for="attendance_cut_custom">কত টাকা কাটবেন</label>
                                        <input type="number" class="form-control bm-mono" id="attendance_cut_custom" name="attendance_cut_custom" value="{{ $customVal }}" min="0" step="0.01" inputmode="decimal" data-calc>
                                    </div>
                                </fieldset>

                                <div class="bm-form-row">
                                    <div><label class="bm-label" for="allowance">নির্দিষ্ট ভাতা <small>প্রোফাইল থেকে</small></label>
                                        <input type="number" class="form-control bm-mono" id="allowance" name="allowance" value="{{ $f('allowance') }}" min="0" step="0.01" inputmode="decimal" data-calc></div>
                                    <div><label class="bm-label" for="bonus">বোনাস / ওভারটাইম</label>
                                        <input type="number" class="form-control bm-mono" id="bonus" name="bonus" value="{{ $num($f('bonus')) }}" min="0" step="0.01" inputmode="decimal" placeholder="৳ ০" data-calc></div>
                                    <div><label class="bm-label" for="loan">অগ্রিম / ঋণ ফেরত</label>
                                        <input type="number" class="form-control bm-mono" id="loan" name="loan" value="{{ $num($f('loan')) }}" min="0" step="0.01" inputmode="decimal" placeholder="৳ ০" data-calc></div>
                                    <div><label class="bm-label" for="other_deduction">অন্যান্য কাটা</label>
                                        <input type="number" class="form-control bm-mono" id="other_deduction" name="other_deduction" value="{{ $num($f('other_deduction')) }}" min="0" step="0.01" inputmode="decimal" placeholder="৳ ০" data-calc></div>
                                </div>

                                <dl class="bm-calc">
                                    <dt>মূল বেতন</dt><dd data-out="basic">{{ $tk($e->basic_salary) }}</dd>
                                    <dt>নির্দিষ্ট ভাতা</dt><dd data-out="allowance">+ ৳ ০</dd>
                                    <dt>বোনাস / ওভারটাইম</dt><dd data-out="bonus">+ ৳ ০</dd>
                                    <dt>হাজিরার কাটা</dt><dd class="bm-text-danger" data-out="cut">− ৳ ০</dd>
                                    <dt>অগ্রিম ও অন্যান্য কাটা</dt><dd data-out="other">− ৳ ০</dd>
                                    <dt class="bm-calc-net">নিট বেতন</dt><dd class="bm-calc-net" data-out="net">৳ ০</dd>
                                </dl>

                                <fieldset class="bm-choice-group">
                                    <legend class="bm-label">অবস্থা</legend>
                                    <div class="bm-seg bm-seg-3">
                                        @foreach(['paid' => ['পরিশোধিত', 'finance'], 'pending' => ['বাকি', 'warn'], 'hold' => ['স্থগিত', 'system']] as $k => [$lb, $pl])
                                            <span class="bm-seg-item bm-c-{{ $pl }}"><input type="radio" name="payment_status" id="ps-{{ $k }}" value="{{ $k }}" @checked($stat === $k)><label for="ps-{{ $k }}">{{ $lb }}</label></span>
                                        @endforeach
                                    </div>
                                </fieldset>
                                <div class="bm-form-row">
                                    <div><label class="bm-label" for="payment_date">দেওয়ার তারিখ <small>পরিশোধিত দিলে আজকের তারিখ বসবে</small></label>
                                        <input type="date" class="form-control" id="payment_date" name="payment_date" value="{{ old('payment_date', $selP->payment_date ? \Carbon\Carbon::parse($selP->payment_date)->format('Y-m-d') : '') }}"></div>
                                    <div><label class="bm-label" for="note">নোট <small>ঐচ্ছিক</small></label>
                                        <input type="text" class="form-control" id="note" name="note" value="{{ old('note', $selP->note) }}" maxlength="500"></div>
                                </div>

                                <p class="bm-help"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> বেতন এখন ক্যাশ বইয়ে ওঠে না। দৈনিক খরচের হিসাব যুক্ত হলে সেটার সাথে মেলানো হবে।</p>
                                <div class="d-flex flex-wrap gap-2">
                                    <button type="submit" class="bm-btn bm-btn-primary"><i class="fa-solid fa-check" aria-hidden="true"></i> সংরক্ষণ</button>
                                    <a class="bm-btn bm-btn-ghost" href="{{ route('hrPayrollSlip', ['id' => $selP->id]) }}"><i class="fa-solid fa-print" aria-hidden="true"></i> স্লিপ প্রিন্ট</a>
                                </div>
                            </form>
                        @endif
                    </div>
                </section>
            @endif
        </div>
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var box = document.querySelector('[data-pay-edit]');
    if (!box || !box.querySelector('form')) return;
    var basic = parseFloat(box.dataset.basic) || 0, rule = parseFloat(box.dataset.rule) || 0;
    var bn = function (s) { return String(s).replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }); };
    var tk = function (n) {
        var v = Math.round(n * 100) / 100, s = Math.abs(v).toFixed(v % 1 ? 2 : 0), p = s.split('.');
        var w = p[0]; if (w.length > 3) { var l = w.slice(-3), r = w.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ','); w = r + ',' + l; }
        return '৳ ' + bn(w + (p[1] ? '.' + p[1] : ''));
    };
    var num = function (id) { var el = box.querySelector('#' + id); return Math.max(0, parseFloat(el && el.value) || 0); };
    var out = function (k, t) { box.querySelector('[data-out="' + k + '"]').textContent = t; };
    function calc() {
        var mode = box.querySelector('[data-mode]:checked').value;
        var cut = mode === 'waive' ? 0 : mode === 'custom' ? num('attendance_cut_custom') : rule;
        var a = num('allowance'), b = num('bonus'), o = num('loan') + num('other_deduction');
        box.querySelector('[data-custom-wrap]').hidden = mode !== 'custom';
        out('allowance', '+ ' + tk(a)); out('bonus', '+ ' + tk(b)); out('cut', '− ' + tk(cut)); out('other', '− ' + tk(o));
        out('net', tk(Math.max(0, basic + a + b - cut - o)));
    }
    box.addEventListener('input', calc); box.addEventListener('change', calc); calc();
});
</script>
@endsection
