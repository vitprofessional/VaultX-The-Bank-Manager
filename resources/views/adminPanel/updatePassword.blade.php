@extends('adminPanel.include')
@section('calculasTitle') পাসওয়ার্ড পরিবর্তন @endsection
@section('calculasBody')
<div class="bm-page bm-c-result">
    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid fa-key" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>পাসওয়ার্ড পরিবর্তন</h1>
            <p>বর্তমান পাসওয়ার্ড দিয়ে নতুন পাসওয়ার্ড ঠিক করুন।</p>
        </div>
        <div class="bm-head-actions"><a class="bm-btn bm-btn-ghost bm-btn-sm" href="{{ route('userProfile') }}"><i class="fa-solid fa-id-badge" aria-hidden="true"></i> আমার প্রোফাইল</a></div>
    </header>

    @if(session()->has('success'))
        <div class="alert alert-success mb-0"><i class="fa-solid fa-circle-check"></i> <span>{{ session('success') }}</span></div>
    @endif
    @if(session()->has('error'))
        <div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ session('error') }}</span></div>
    @endif

    <div class="bm-layout bm-layout-users">
        <section class="bm-panel">
            <div class="bm-panel-head bm-c-result"><span class="bm-card-icon"><i class="fa-solid fa-key" aria-hidden="true"></i></span><h2>নতুন পাসওয়ার্ড</h2></div>
            <form class="bm-panel-body bm-form" method="POST" action="{{ route('updatePassword') }}" id="pwForm" style="max-width:560px" autocomplete="off">
                @csrf
                @if($errors->any())
                    <div class="alert alert-danger mb-0" role="alert"><i class="fa-solid fa-circle-exclamation"></i> <span>@foreach($errors->all() as $e){{ $e }}@if(!$loop->last)<br>@endif @endforeach</span></div>
                @endif
                <div><label class="bm-label" for="loginPass">বর্তমান পাসওয়ার্ড</label><input type="password" class="form-control form-control-lg" id="loginPass" name="loginPass" required autocomplete="current-password"></div>
                <div><label class="bm-label" for="newPass">নতুন পাসওয়ার্ড</label><input type="password" class="form-control form-control-lg" id="newPass" name="newPass" minlength="8" maxlength="64" required autocomplete="new-password" placeholder="কমপক্ষে ৮ অক্ষর">
                    <div class="bm-meter" id="meter" data-level="0" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
                    <div class="bm-help" id="meterText" aria-live="polite">&nbsp;</div></div>
                <div><label class="bm-label" for="confirmPass">নতুন পাসওয়ার্ড আবার</label><input type="password" class="form-control form-control-lg" id="confirmPass" name="confirmPass" required autocomplete="new-password" placeholder="আবার লিখুন">
                    <div class="bm-help" id="matchText" aria-live="polite">&nbsp;</div></div>
                <div class="bm-form-actions">
                    <button type="submit" class="bm-btn bm-btn-primary"><i class="fa-solid fa-check" aria-hidden="true"></i> পাসওয়ার্ড বদলান</button>
                    <a href="{{ route('userProfile') }}" class="bm-btn bm-btn-ghost"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> বাতিল</a>
                </div>
            </form>
        </section>

        <div class="bm-stack">
            <section class="bm-panel">
                <div class="bm-panel-head bm-c-result"><span class="bm-card-icon"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></span><h2>পাসওয়ার্ডের নিয়ম</h2></div>
                <div class="bm-panel-body">
                    <ul class="bm-rule-list" id="rules">
                        <li data-rule="len"><i class="fa-solid fa-check" aria-hidden="true"></i> কমপক্ষে ৮ অক্ষর <small>(আবশ্যক)</small></li>
                        <li data-rule="upper"><i class="fa-solid fa-check" aria-hidden="true"></i> একটি বড় হাতের ইংরেজি অক্ষর</li>
                        <li data-rule="digit"><i class="fa-solid fa-check" aria-hidden="true"></i> একটি সংখ্যা</li>
                        <li data-rule="sym"><i class="fa-solid fa-check" aria-hidden="true"></i> একটি চিহ্ন (যেমন @ # !)</li>
                    </ul>
                    <p class="bm-help">আগের পাসওয়ার্ডের মতো হওয়া যাবে না। বদলানোর পর অন্য কম্পিউটারে খোলা সেশন বন্ধ হবে; আপনি এখানে লগইন থাকবেন। কাজটি অডিট লগে ওঠে।</p>
                </div>
            </section>
            <section class="bm-panel">
                <div class="bm-panel-head bm-c-warn"><span class="bm-card-icon"><i class="fa-solid fa-lock" aria-hidden="true"></i></span><h2>নিরাপত্তার পরামর্শ</h2></div>
                <div class="bm-panel-body"><ul class="bm-rules">
                    <li>নাম, মোবাইল নম্বর বা জন্মসাল পাসওয়ার্ডে রাখবেন না।</li>
                    <li>অন্য কাউকে পাসওয়ার্ড বলবেন না, কাগজে লিখে কম্পিউটারের পাশে রাখবেন না।</li>
                    <li>ভুলে গেলে সুপার অ্যাডমিন নতুন পাসওয়ার্ড দিতে পারবেন।</li>
                </ul></div>
            </section>
        </div>
    </div>
</div>
<script>
(function () {
    var np = document.getElementById('newPass'), cp = document.getElementById('confirmPass');
    var meter = document.getElementById('meter'), mt = document.getElementById('meterText'), mm = document.getElementById('matchText');
    var names = ['', 'দুর্বল', 'মোটামুটি', 'ভালো', 'খুব ভালো'];
    function check() {
        var v = np.value, ok = { len: v.length >= 8, upper: /[A-Z]/.test(v), digit: /\d/.test(v), sym: /[^A-Za-z0-9]/.test(v) };
        document.querySelectorAll('#rules li').forEach(function (li) { li.classList.toggle('is-ok', !!ok[li.dataset.rule]); });
        var lvl = !v ? 0 : !ok.len ? 1 : Math.min(4, 1 + ok.upper + ok.digit + ok.sym);
        meter.dataset.level = lvl; mt.textContent = names[lvl] || ' ';
        mm.textContent = cp.value ? (cp.value === v ? 'দুটি পাসওয়ার্ড মিলেছে' : 'দুটি পাসওয়ার্ড মিলছে না') : ' ';
        mm.style.color = cp.value ? (cp.value === v ? '#15803D' : '#B91C1C') : '';
    }
    np.addEventListener('input', check); cp.addEventListener('input', check);
})();
</script>
@endsection
