@extends('adminPanel.include')
@section('calculasTitle') আমার প্রোফাইল @endsection
@section('calculasBody')
@php
    use App\Support\AuditLabels as L;
    use App\Support\BnFormat;
    $bn = fn ($v) => BnFormat::digits($v);
    $fmt = function ($dt) use ($bn) {
        if (!$dt) return '—';
        $time = $bn($dt->format('h:i')) . ' ' . $dt->format('A');
        return $dt->isToday() ? 'আজ ' . $time : ($dt->isYesterday() ? 'গতকাল ' . $time : BnFormat::dayMonth($dt) . ', ' . $time);
    };
    $rolePal = [1 => 'teacher', 2 => 'academic', 3 => 'website', 4 => 'warn'];
    $icons = ['auth' => 'fa-right-to-bracket', 'config' => 'fa-sliders', 'employee' => 'fa-key'];
@endphp

<div class="bm-page bm-c-website">
    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid fa-id-badge" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>আমার প্রোফাইল</h1>
            <p>নিজের নাম, মোবাইল ও ইমেইল ঠিক রাখুন। ভূমিকা ও লগইন আইডি অ্যাডমিন ঠিক করেন।</p>
        </div>
    </header>

    @if(session()->has('success'))
        <div class="alert alert-success mb-0"><i class="fa-solid fa-circle-check"></i> <span>{{ session('success') }}</span></div>
    @endif
    @if(session()->has('error'))
        <div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ session('error') }}</span></div>
    @endif

    <div class="bm-layout bm-layout-users">
        <div class="bm-stack">
            <section class="bm-panel">
                <div class="bm-panel-head bm-c-website"><span class="bm-card-icon"><i class="fa-solid fa-user" aria-hidden="true"></i></span><h2>আমি</h2></div>
                <div class="bm-panel-body bm-profile-side">
                    <span class="bm-avatar bm-c-website" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($me->name), 0, 1)) }}</span>
                    <h3 class="h5 mb-1">{{ $me->name }}</h3>
                    <span class="bm-tag bm-c-{{ $rolePal[(int) $me->profileType] ?? 'system' }}">{{ L::ROLES[(int) $me->profileType] ?? '' }}</span>
                    <p class="bm-help">লগইন আইডি: <b class="bm-mono">{{ $me->employeeId }}</b></p>
                </div>
            </section>
            <section class="bm-panel">
                <div class="bm-panel-head bm-c-website"><span class="bm-card-icon"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i></span><h2>আমার সাম্প্রতিক কাজ</h2></div>
                <div class="bm-panel-body">
                    @if($recent->isEmpty())
                        <div class="bm-empty-state"><i class="fa-solid fa-clock" aria-hidden="true"></i> এখনো কোনো কাজ নেই।</div>
                    @else
                        <ul class="bm-activity">
                            @foreach($recent as $r)
                                <li><span class="bm-card-icon bm-c-{{ L::module($r->action)[1] }}"><i class="fa-solid {{ $icons[explode('.', $r->action)[0]] ?? 'fa-pen' }}" aria-hidden="true"></i></span>
                                    <div><strong>{{ L::action($r->action) }}</strong><small class="d-block text-muted">{{ $fmt($r->created_at) }}@if($r->ip_address) · {{ $r->ip_address }}@endif</small></div></li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>
        </div>

        <div class="bm-stack">
            <section class="bm-panel">
                <div class="bm-panel-head bm-c-website"><span class="bm-card-icon"><i class="fa-solid fa-id-card" aria-hidden="true"></i></span><h2>প্রোফাইলের তথ্য</h2></div>
                <form class="bm-panel-body bm-form" method="POST" action="{{ route('updateEmployeeProfile') }}">
                    @csrf
                    @if($errors->any())
                        <div class="alert alert-danger mb-0" role="alert"><i class="fa-solid fa-circle-exclamation"></i> <span>@foreach($errors->all() as $e){{ $e }}@if(!$loop->last)<br>@endif @endforeach</span></div>
                    @endif
                    <div class="bm-form-row">
                        <div><label class="bm-label" for="employeeName">পূর্ণ নাম</label><input type="text" class="form-control form-control-lg" id="employeeName" name="employeeName" value="{{ old('employeeName', $me->name) }}" maxlength="255" required></div>
                        <div><label class="bm-label" for="employeeMobile">মোবাইল</label><input type="text" class="form-control form-control-lg bm-mono" id="employeeMobile" name="employeeMobile" value="{{ old('employeeMobile', $me->mobile) }}" maxlength="30" inputmode="tel"></div>
                    </div>
                    <div class="bm-form-row">
                        <div><label class="bm-label" for="employeeMail">ইমেইল <small>ঐচ্ছিক</small></label><input type="email" class="form-control form-control-lg" id="employeeMail" name="employeeMail" value="{{ old('employeeMail', $me->email) }}" maxlength="255"></div>
                        <div><label class="bm-label" for="loginIdShow">লগইন আইডি</label><input type="text" class="form-control form-control-lg bm-mono" id="loginIdShow" value="{{ $me->employeeId }}" readonly><div class="bm-help">আইডি বদলানো যায় না।</div></div>
                    </div>
                    <div class="bm-form-actions">
                        <button type="submit" class="bm-btn bm-btn-primary"><i class="fa-solid fa-check" aria-hidden="true"></i> প্রোফাইল সংরক্ষণ</button>
                        <a href="{{ route('changeUserPass') }}" class="bm-btn bm-btn-ghost"><i class="fa-solid fa-key" aria-hidden="true"></i> পাসওয়ার্ড পরিবর্তন</a>
                    </div>
                </form>
            </section>
            <section class="bm-panel">
                <div class="bm-panel-head bm-c-website"><span class="bm-card-icon"><i class="fa-solid fa-lock" aria-hidden="true"></i></span><h2>সেশন</h2></div>
                <div class="bm-panel-body">
                    <dl class="bm-dl-grid">
                        <dt>এই সেশন শুরু</dt><dd>{{ $loginAt ? $fmt(\Carbon\Carbon::parse($loginAt)) : '—' }}</dd>
                        <dt>আইপি</dt><dd class="bm-mono">{{ request()->ip() }}</dd>
                        <dt>শেষ ব্যর্থ লগইন চেষ্টা</dt><dd>{{ $lastFailed ? $fmt($lastFailed->created_at) : 'নেই' }}</dd>
                    </dl>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
