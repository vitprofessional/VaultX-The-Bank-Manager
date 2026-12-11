@php
    use App\Support\BnFormat;
    $bn = fn ($x) => BnFormat::digits($x);
    $cfg = \Illuminate\Support\Facades\Schema::hasTable('server_configs') ? \App\Models\ServerConfig::first() : null;
    $outletName = $cfg?->business_name ?: 'Bank Manager';
    $logo = !empty($cfg?->bank_logo) ? asset('public/upload/logos/' . $cfg->bank_logo) : null;
    $fmt = function ($t) use ($bn) { return $t ? $bn(\Carbon\Carbon::createFromFormat('H:i:s', strlen($t) === 5 ? $t . ':00' : $t)->format('h:i')) . ' ' . (\Carbon\Carbon::createFromFormat('H:i:s', strlen($t) === 5 ? $t . ':00' : $t)->format('A') === 'AM' ? 'সকাল' : 'বিকাল') : null; };
    $start = \Carbon\Carbon::createFromFormat('H:i', $hours['start']);
    $startLabel = $bn($start->format('g:i')) . ' ' . ($start->format('A') === 'AM' ? 'সকাল' : 'বিকাল');
    $in = $todayAttendance?->check_in_time;
    $out = $todayAttendance?->check_out_time;
    $st = $todayAttendance?->status;
    $byAdmin = $todayAttendance && $todayAttendance->marked_by !== null;
    $labels = ['present' => 'উপস্থিত', 'late' => 'দেরি', 'absent' => 'অনুপস্থিত', 'leave' => 'ছুটি'];
    $palette = ['present' => 'finance', 'late' => 'warn', 'absent' => 'danger', 'leave' => 'student'];
    $lateMinutes = $in && $st === 'late' ? max(0, (int) \Carbon\Carbon::createFromFormat('H:i', $hours['start'])->diffInMinutes(\Carbon\Carbon::createFromFormat('H:i:s', $in), false)) : 0;
@endphp
<!doctype html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>কর্মী প্যানেল | {{ $outletName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://kit.fontawesome.com/32dcd4a478.js" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="{{ asset('public/css/bm-modern.css') }}?v={{ @filemtime(public_path('css/bm-modern.css')) }}">
</head>
<body class="bm-modern bm-staff-body">
<header class="bm-staff-top">
    <div class="bm-staff-top-in">
        <span class="bm-staff-brand">
            @if($logo)<img src="{{ $logo }}" alt="" width="40" height="40">@else<span class="bm-brand-mark"><i class="fa-solid fa-building-columns" aria-hidden="true"></i></span>@endif
            <span><strong>{{ $outletName }}</strong><small>কর্মী প্যানেল</small></span>
        </span>
        <span class="bm-staff-user">
            <span class="bm-avatar bm-c-staff" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($staff->full_name), 0, 1)) }}</span>
            <span><strong>{{ $staff->full_name }}</strong><small>{{ $staff->employee_code }}</small></span>
            <a href="{{ route('staffLogout') }}" class="bm-btn bm-btn-ghost bm-btn-sm"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> লগআউট</a>
        </span>
    </div>
</header>

<main class="bm-staff-main">
    @if(session()->has('success'))<div class="alert alert-success mb-0" role="status"><i class="fa-solid fa-circle-check"></i> <span>{{ session('success') }}</span></div>@endif
    @if(session()->has('error'))<div class="alert alert-danger mb-0" role="alert"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ session('error') }}</span></div>@endif
    @if($errors->any())<div class="alert alert-danger mb-0" role="alert"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ $errors->first() }}</span></div>@endif

    <div class="bm-layout bm-layout-main">
        <div class="bm-stack">
            <section class="bm-panel bm-c-attendance bm-today">
                <div class="bm-panel-body">
                    <div class="bm-today-head">
                        <div>
                            <h1>আজকের হাজিরা</h1>
                            <p>{{ BnFormat::date($now) }} · অফিস শুরু {{ $startLabel }}</p>
                        </div>
                        <div class="bm-clock"><small>এখন</small><strong data-clock>{{ $bn($now->format('h:i')) }} {{ $now->format('A') === 'AM' ? 'সকাল' : 'বিকাল' }}</strong></div>
                    </div>

                    <div class="bm-today-steps">
                        <div class="bm-today-step {{ $in ? 'is-done' : '' }}">
                            <small>আসা</small>
                            <strong>{{ $in ? $fmt($in) : '— : —' }}</strong>
                            <span>@if($st === 'late')দেরি · {{ $bn($lateMinutes) }} মিনিট @elseif($in) সময়মতো @elseif($st === 'leave') ছুটি @elseif($st === 'absent') অনুপস্থিত @else এখনো দেননি @endif</span>
                        </div>
                        <div class="bm-today-step {{ $out ? 'is-done' : '' }}">
                            <small>যাওয়া</small>
                            <strong>{{ $out ? $fmt($out) : '— : —' }}</strong>
                            <span>{{ $out ? 'দেওয়া হয়েছে' : 'এখনো দেননি' }}</span>
                        </div>
                    </div>

                    @if(!$staff->attendance_access)
                        <div class="bm-note"><i class="fa-solid fa-lock" aria-hidden="true"></i><span>আপনার অ্যাকাউন্টে নিজে হাজিরা দেওয়ার অনুমতি নেই। অ্যাডমিন আপনার হাজিরা দেবেন।</span></div>
                    @elseif($byAdmin && $st !== null)
                        <div class="bm-note bm-note-warn"><i class="fa-solid fa-user-shield" aria-hidden="true"></i><span>আজকের হাজিরা অ্যাডমিন "{{ $labels[$st] }}" দিয়েছেন। ভুল হলে অ্যাডমিনকে বলুন।</span></div>
                    @elseif(!$todayAttendance)
                        <form method="POST" action="{{ route('staffCheckIn') }}">
                            @csrf
                            <button type="submit" class="bm-today-btn bm-today-in"><i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i> আমি এসেছি — আসার সময় দিন</button>
                        </form>
                        <details class="bm-leave">
                            <summary>আজ ছুটিতে থাকলে জানান</summary>
                            <form method="POST" action="{{ route('staffLeaveToday') }}" class="bm-leave-form">
                                @csrf
                                <label class="bm-label" for="leaveNote">ছুটির কারণ</label>
                                <input type="text" class="form-control" id="leaveNote" name="note" maxlength="250" required>
                                <button type="submit" class="bm-btn bm-btn-ghost bm-btn-sm">ছুটি জানান</button>
                            </form>
                        </details>
                    @elseif($in && !$out)
                        <form method="POST" action="{{ route('staffCheckOut') }}">
                            @csrf
                            <button type="submit" class="bm-today-btn bm-today-out"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> এখন যাচ্ছি — যাওয়ার সময় দিন</button>
                        </form>
                    @else
                        <div class="bm-note"><i class="fa-solid fa-circle-check" aria-hidden="true"></i><span>আজকের হাজিরা সম্পূর্ণ। ধন্যবাদ!</span></div>
                    @endif

                    <p class="bm-help mb-0 mt-3"><i class="fa-solid fa-clock" aria-hidden="true"></i> সময় অফিসের সার্ভার থেকে নেওয়া হয়, হাতে বদলানো যায় না। ভুল হলে অ্যাডমিন ঠিক করে দেবেন।</p>
                </div>
            </section>

            <section class="bm-panel">
                <div class="bm-panel-head bm-c-student"><span class="bm-card-icon"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i></span><h2>{{ BnFormat::monthYear($now) }}-এর হিসাব</h2></div>
                <div class="bm-panel-body">
                    <div class="bm-att-boxes">
                        <span class="bm-c-finance"><b>{{ $bn($month['present']) }}</b>উপস্থিত</span>
                        <span class="bm-c-warn"><b>{{ $bn($month['late']) }}</b>দেরি</span>
                        <span class="bm-c-danger"><b>{{ $bn($month['absent']) }}</b>অনুপস্থিত</span>
                        <span class="bm-c-student"><b>{{ $bn($month['leave']) }}</b>ছুটি</span>
                    </div>
                </div>
            </section>

            <section class="bm-panel">
                <div class="bm-panel-head bm-c-attendance"><span class="bm-card-icon"><i class="fa-solid fa-list" aria-hidden="true"></i></span><h2>সাম্প্রতিক হাজিরা</h2></div>
                <div class="bm-panel-body">
                    @if($recentAttendance->isEmpty())
                        <div class="bm-empty-state"><i class="fa-solid fa-calendar" aria-hidden="true"></i>এখনো কোনো হাজিরা নেই।</div>
                    @else
                        <div class="bm-table-wrap">
                            <table class="bm-table">
                                <thead><tr><th scope="col">তারিখ</th><th scope="col">অবস্থা</th><th scope="col">আসা</th><th scope="col">যাওয়া</th></tr></thead>
                                <tbody>
                                    @foreach($recentAttendance as $r)
                                        <tr>
                                            <td>{{ BnFormat::dayMonth(\Carbon\Carbon::parse($r->attendance_date)) }}</td>
                                            <td><span class="bm-tag bm-c-{{ $palette[$r->status] ?? 'system' }}">{{ $labels[$r->status] ?? $r->status }}</span></td>
                                            <td>{{ $r->check_in_time ? $fmt($r->check_in_time) : '—' }}</td>
                                            <td>{{ $r->check_out_time ? $fmt($r->check_out_time) : '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        <aside class="bm-stack">
            <section class="bm-panel">
                <div class="bm-panel-head bm-c-staff"><span class="bm-card-icon"><i class="fa-solid fa-user" aria-hidden="true"></i></span><h2>আমার প্রোফাইল</h2></div>
                <form method="POST" action="{{ route('staffProfileSave') }}" class="bm-panel-body bm-form">
                    @csrf
                    <div><label class="bm-label" for="pn">নাম</label><input type="text" class="form-control" id="pn" name="full_name" value="{{ old('full_name', $staff->full_name) }}" maxlength="255" required></div>
                    <div><label class="bm-label" for="pm">মোবাইল</label><input type="tel" class="form-control bm-mono" id="pm" name="mobile" value="{{ old('mobile', $staff->mobile) }}" maxlength="30"></div>
                    <div><label class="bm-label" for="pe">ইমেইল <small>ঐচ্ছিক</small></label><input type="email" class="form-control" id="pe" name="email" value="{{ old('email', $staff->email) }}" maxlength="255"></div>
                    <p class="bm-help mb-0">পদ, বেতন ও কোড শুধু অ্যাডমিন বদলাতে পারেন।</p>
                    <button type="submit" class="bm-btn bm-btn-primary"><i class="fa-solid fa-check" aria-hidden="true"></i> প্রোফাইল সংরক্ষণ</button>
                </form>
            </section>
            @if($staff->device_bound_at)
                <div class="bm-note"><i class="fa-solid fa-desktop" aria-hidden="true"></i><span>এই অ্যাকাউন্ট এই কম্পিউটারের সাথে যুক্ত ({{ BnFormat::dayMonth($staff->device_bound_at) }} থেকে)।</span></div>
            @endif
        </aside>
    </div>
</main>

<script>
(function () {
    var el = document.querySelector('[data-clock]');
    if (!el) return;
    // কম্পিউটারের ঘড়ি শুধু দেখানোর জন্য; হাজিরার আসল সময় সার্ভার থেকে বসে
    var base = {{ $now->timestamp * 1000 }}, loaded = Date.now();
    var bn = function (s) { return String(s).replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }); };
    function tick() {
        var d = new Date(base + (Date.now() - loaded)), h = d.getHours(), m = d.getMinutes();
        var ap = h < 12 ? 'সকাল' : 'বিকাল'; h = h % 12 || 12;
        el.textContent = bn((h < 10 ? '0' : '') + h + ':' + (m < 10 ? '0' : '') + m) + ' ' + ap;
    }
    tick(); setInterval(tick, 15000);
})();
</script>
</body>
</html>
