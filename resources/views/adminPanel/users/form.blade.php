@extends('adminPanel.include')
@section('calculasTitle') {{ $profile ? 'ইউজার সম্পাদনা' : 'নতুন ইউজার' }} @endsection
@section('calculasBody')
@php
    use App\Support\BnFormat;
    $isEdit = (bool) $profile;
    $v = fn ($key, $fallback = '') => old($key, $fallback);
    $roleNow = (int) $v('profileType', $profile->profileType ?? array_key_last($roles));
    $activeNow = (string) $v('is_active', ($profile && !$profile->isActive()) ? '0' : '1');
    $lastSuper = $lastSuper ?? false;
@endphp

<div class="bm-page bm-c-academic">
    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid {{ $isEdit ? 'fa-user-pen' : 'fa-user-plus' }}" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>{{ $isEdit ? 'ইউজার সম্পাদনা' : 'নতুন ইউজার' }}</h1>
            <p>{{ $isEdit ? $profile->name . ' · ' . $profile->employeeId : 'নাম, ভূমিকা ও পাসওয়ার্ড এক পেজেই।' }}</p>
        </div>
        <div class="bm-head-actions">
            <a class="bm-btn bm-btn-ghost bm-btn-sm" href="{{ route('bankEmployee') }}"><i class="fa-solid fa-list" aria-hidden="true"></i> ইউজার তালিকা</a>
        </div>
    </header>

    @if(session()->has('error'))
        <div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ session('error') }}</span></div>
    @endif

    <div class="bm-layout bm-layout-main">
        <section class="bm-panel">
            <div class="bm-panel-head bm-c-academic"><span class="bm-card-icon"><i class="fa-solid fa-user" aria-hidden="true"></i></span><h2>ইউজারের তথ্য</h2></div>
            <form class="bm-panel-body bm-form" method="POST" action="{{ route('employeeRegister') }}" autocomplete="off">
                @csrf
                <input type="hidden" name="profileId" value="{{ $profile->id ?? '' }}">

                @if($errors->any())
                    <div class="alert alert-danger mb-0" role="alert"><i class="fa-solid fa-circle-exclamation"></i>
                        <span>@foreach($errors->all() as $e){{ $e }}@if(!$loop->last)<br>@endif @endforeach</span></div>
                @endif

                <div class="bm-form-row">
                    <div><label class="bm-label" for="employeeName">পূর্ণ নাম</label>
                        <input type="text" class="form-control form-control-lg" id="employeeName" name="employeeName" value="{{ $v('employeeName', $profile->name ?? '') }}" maxlength="255" required @unless($isEdit) autofocus @endunless></div>
                    <div><label class="bm-label" for="loginId">লগইন আইডি</label>
                        <input type="text" class="form-control form-control-lg bm-mono" id="loginId" name="loginId" value="{{ $v('loginId', $profile->employeeId ?? '') }}" maxlength="60" pattern="[A-Za-z0-9_.\-]+" @if($isEdit) readonly @else required @endif>
                        <div class="bm-help">{{ $isEdit ? 'লগইন আইডি পরে বদলানো যায় না।' : 'ইংরেজি অক্ষর ও সংখ্যা, ফাঁকা ছাড়া। পরে বদলানো যাবে না।' }}</div></div>
                </div>
                <div class="bm-form-row">
                    <div><label class="bm-label" for="employeeMobile">মোবাইল <small>ঐচ্ছিক</small></label>
                        <input type="text" class="form-control form-control-lg bm-mono" id="employeeMobile" name="employeeMobile" value="{{ $v('employeeMobile', $profile->mobile ?? '') }}" maxlength="30" inputmode="tel" placeholder="01XXXXXXXXX"></div>
                    <div><label class="bm-label" for="employeeMail">ইমেইল <small>ঐচ্ছিক</small></label>
                        <input type="email" class="form-control form-control-lg" id="employeeMail" name="employeeMail" value="{{ $v('employeeMail', $profile->email ?? '') }}" maxlength="255" placeholder="name@example.com"></div>
                </div>

                <fieldset class="bm-choice-group">
                    <legend class="bm-label">ভূমিকা</legend>
                    <div class="bm-choice-grid bm-choice-grid-2">
                        @foreach($roles as $rid => [$rname, $rdesc])
                            <div class="bm-choice bm-c-academic"><input type="radio" name="profileType" id="role-{{ $rid }}" value="{{ $rid }}" @checked($roleNow === $rid) @disabled($lastSuper && $rid !== 1)><label for="role-{{ $rid }}"><span class="bm-choice-icon"><i class="fa-solid fa-user-shield" aria-hidden="true"></i></span><span><strong>{{ $rname }}</strong><small>{{ $rdesc }}</small></span></label></div>
                        @endforeach
                    </div>
                    @if($lastSuper)<div class="bm-help">ইনি শেষ সক্রিয় সুপার অ্যাডমিন, তাই ভূমিকা ও অবস্থা বদলানো যাবে না।</div><input type="hidden" name="profileType" value="1">@endif
                </fieldset>

                <fieldset class="bm-choice-group">
                    <legend class="bm-label">অবস্থা</legend>
                    <div class="bm-choice-grid bm-choice-grid-2">
                        <div class="bm-choice bm-c-finance"><input type="radio" name="is_active" id="act-1" value="1" @checked($activeNow === '1')><label for="act-1"><span class="bm-choice-icon"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></span><span><strong>সক্রিয়</strong><small>লগইন করতে পারবেন</small></span></label></div>
                        <div class="bm-choice bm-c-system"><input type="radio" name="is_active" id="act-0" value="0" @checked($activeNow === '0') @disabled($lastSuper)><label for="act-0"><span class="bm-choice-icon"><i class="fa-solid fa-ban" aria-hidden="true"></i></span><span><strong>নিষ্ক্রিয়</strong><small>লগইন বন্ধ, রেকর্ড থাকবে</small></span></label></div>
                    </div>
                </fieldset>

                <div>
                    <label class="bm-label" for="loginPass">পাসওয়ার্ড <small>{{ $isEdit ? 'বদলাতে চাইলে লিখুন' : 'আবশ্যক' }}</small></label>
                    <div class="bm-pass-row">
                        <input type="text" class="form-control form-control-lg bm-mono" id="loginPass" name="loginPass" minlength="8" maxlength="64" autocomplete="new-password" placeholder="কমপক্ষে ৮ অক্ষর" @unless($isEdit) required @endunless>
                        <button type="button" class="bm-btn bm-btn-ghost" id="genPass"><i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i> নিজে থেকে তৈরি করুন</button>
                    </div>
                    <div class="bm-help">{{ $isEdit ? 'খালি রাখলে আগের পাসওয়ার্ডই থাকবে। বদলালে ইউজারের খোলা সেশন বন্ধ হবে।' : 'নিজে থেকে তৈরি করলে পাসওয়ার্ডটি লিখে ইউজারকে দিয়ে দিন — সংরক্ষণের পর আর দেখা যাবে না।' }}</div>
                </div>

                <div class="bm-form-actions">
                    <button type="submit" class="bm-btn bm-btn-primary"><i class="fa-solid fa-check" aria-hidden="true"></i> সংরক্ষণ করুন</button>
                    <a href="{{ route('bankEmployee') }}" class="bm-btn bm-btn-ghost"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> বাতিল</a>
                </div>
            </form>
        </section>

        <div class="bm-stack">
            @if($isEdit)
                <section class="bm-panel">
                    <div class="bm-panel-head bm-c-academic"><span class="bm-card-icon"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></span><h2>এক নজরে</h2></div>
                    <div class="bm-panel-body">
                        <dl class="bm-dl-grid">
                            <dt>তৈরি হয়েছে</dt><dd>{{ $profile->created_at ? BnFormat::dayMonth($profile->created_at) : '—' }}</dd>
                            <dt>তৈরি করেছেন</dt><dd>{{ $creatorName ?: '—' }}</dd>
                            <dt>শেষ লগইন</dt><dd>{{ $profile->last_login_at ? BnFormat::dayMonth($profile->last_login_at) . ', ' . BnFormat::digits($profile->last_login_at->format('h:i')) . ' ' . $profile->last_login_at->format('A') : 'এখনো না' }}</dd>
                            <dt>শেষ আইপি</dt><dd class="bm-mono">{{ $profile->last_login_ip ?: '—' }}</dd>
                        </dl>
                    </div>
                </section>
                <section class="bm-panel">
                    <div class="bm-panel-head bm-c-danger"><span class="bm-card-icon"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></span><h2>লগইন বন্ধ বা পাসওয়ার্ড রিসেট</h2></div>
                    <div class="bm-panel-body">
                        <p class="bm-help mt-0">ইউজার মোছা যায় না — নিষ্ক্রিয় করলে আগের সব রেকর্ড থেকে যায়।</p>
                        <div class="d-flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('employeeToggle', ['id' => $profile->id]) }}" @if($profile->isActive()) onsubmit="return confirm('নিষ্ক্রিয় হলে আর লগইন করতে পারবেন না। চালিয়ে যাবেন?')" @endif>@csrf
                                <button type="submit" class="bm-btn {{ $profile->isActive() ? 'bm-btn-danger-ghost' : 'bm-btn-ghost' }}" @disabled($lastSuper)><i class="fa-solid {{ $profile->isActive() ? 'fa-ban' : 'fa-circle-check' }}" aria-hidden="true"></i> {{ $profile->isActive() ? 'নিষ্ক্রিয় করুন' : 'সক্রিয় করুন' }}</button></form>
                            <form method="POST" action="{{ route('employeeResetPass', ['id' => $profile->id]) }}" onsubmit="return confirm('নতুন পাসওয়ার্ড তৈরি হবে এবং খোলা সেশন বন্ধ হবে। চালিয়ে যাবেন?')">@csrf
                                <button type="submit" class="bm-btn bm-btn-ghost"><i class="fa-solid fa-key" aria-hidden="true"></i> পাসওয়ার্ড রিসেট</button></form>
                        </div>
                    </div>
                </section>
            @else
                <section class="bm-panel">
                    <div class="bm-panel-head bm-c-warn"><span class="bm-card-icon"><i class="fa-solid fa-lightbulb" aria-hidden="true"></i></span><h2>মনে রাখুন</h2></div>
                    <div class="bm-panel-body">
                        <ul class="bm-rules">
                            <li>ভূমিকা অনুযায়ী ইউজার শুধু নিজের কাজের মেনু দেখবেন।</li>
                            <li>লগইন আইডি একবার দিলে বদলানো যায় না।</li>
                            <li>ইউজার মোছা যায় না, শুধু নিষ্ক্রিয় করা যায়।</li>
                        </ul>
                    </div>
                </section>
            @endif
        </div>
    </div>
</div>
<script>
document.getElementById('genPass').addEventListener('click', function () {
    var chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789', out = '', a = new Uint32Array(10);
    crypto.getRandomValues(a);
    for (var i = 0; i < 10; i++) out += chars[a[i] % chars.length];
    var f = document.getElementById('loginPass'); f.value = out; f.focus(); f.select();
});
</script>
@endsection
