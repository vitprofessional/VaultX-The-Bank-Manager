@extends('adminPanel.include')
@section('calculasTitle') নতুন রেমিট্যান্স পেমেন্ট @endsection
@section('calculasBody')
@php
    use App\Models\Remittance;
    use App\Support\BnFormat;
    $idNow = old('id_type', 'nid');
    $stNow = old('status', 'printed');
@endphp
<div class="bm-page bm-c-teacher">
    <header class="bm-page-head">
        <span class="bm-head-icon" style="background:#4338CA"><i class="fa-solid fa-coins" aria-hidden="true"></i></span>
        <div class="bm-head-copy"><h1>নতুন রেমিট্যান্স পেমেন্ট</h1><p>প্রাপকের তথ্য ভরুন; টাকার কথা ও তারিখ নিজে থেকে বসবে।</p></div>
        <div class="bm-head-actions"><a class="bm-btn bm-btn-ghost bm-btn-sm" href="{{ route('serviceDesk') }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> হাব</a></div>
    </header>

    @if($errors->any())<div class="alert alert-danger mb-0" role="alert"><i class="fa-solid fa-circle-exclamation"></i> <span>@foreach($errors->all() as $e){{ $e }}@if(!$loop->last)<br>@endif @endforeach</span></div>@endif

    <form method="POST" action="{{ route('remittanceStore') }}">
    @csrf
    <div class="bm-layout bm-layout-main">
        <div class="bm-stack">
            <section class="bm-panel">
                <div class="bm-panel-head bm-c-system-ind"><span class="bm-card-icon"><i class="fa-solid fa-user" aria-hidden="true"></i></span><h2>প্রাপকের তথ্য</h2></div>
                <div class="bm-panel-body bm-form">
                    <div class="bm-form-row">
                        <div><label class="bm-label" for="rn">প্রাপকের পূর্ণ নাম</label><input id="rn" name="receiver_name" class="form-control form-control-lg" maxlength="150" value="{{ old('receiver_name') }}" required autofocus></div>
                        <div><label class="bm-label" for="rm">মোবাইল নম্বর</label><input id="rm" name="receiver_mobile" class="form-control form-control-lg bm-mono" maxlength="30" inputmode="tel" value="{{ old('receiver_mobile') }}"></div>
                    </div>
                    <div class="bm-form-row">
                        <div><label class="bm-label" for="ra">বর্তমান ঠিকানা</label><input id="ra" name="receiver_address" class="form-control form-control-lg" maxlength="255" value="{{ old('receiver_address') }}"></div>
                        <div><label class="bm-label" for="rf">পিতা / স্বামীর নাম</label><input id="rf" name="receiver_father" class="form-control form-control-lg" maxlength="150" value="{{ old('receiver_father') }}"></div>
                    </div>
                    <fieldset class="bm-choice-group"><legend class="bm-label">আইডির ধরন</legend>
                        <div class="bm-cat-chips">
                            @foreach(Remittance::ID_TYPES as $k => $l)
                                <span class="bm-cat-chip bm-c-system-ind"><input type="radio" name="id_type" id="idt-{{ $k }}" value="{{ $k }}" @checked($idNow === $k)><label for="idt-{{ $k }}">{{ $l }}</label></span>
                            @endforeach
                        </div>
                    </fieldset>
                    <div class="bm-form-row">
                        <div><label class="bm-label" for="idn">আইডি নম্বর</label><input id="idn" name="id_number" class="form-control form-control-lg bm-mono" maxlength="60" value="{{ old('id_number') }}"></div>
                        <div><label class="bm-label" for="ref">PIN / রেফারেন্স নম্বর</label><input id="ref" name="reference_no" class="form-control form-control-lg bm-mono" maxlength="60" value="{{ old('reference_no') }}"></div>
                    </div>
                </div>
            </section>

            <section class="bm-panel">
                <div class="bm-panel-head bm-c-system-ind"><span class="bm-card-icon"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i></span><h2>প্রেরকের তথ্য</h2></div>
                <div class="bm-panel-body bm-form"><div class="bm-form-row">
                    <div><label class="bm-label" for="sn">প্রেরকের পূর্ণ নাম <small>ঐচ্ছিক</small></label><input id="sn" name="sender_name" class="form-control form-control-lg" maxlength="150" value="{{ old('sender_name') }}"></div>
                    <div><label class="bm-label" for="sc">প্রেরণকারী দেশ <small>ঐচ্ছিক</small></label><input id="sc" name="sender_country" class="form-control form-control-lg" maxlength="80" value="{{ old('sender_country') }}"></div>
                </div></div>
            </section>

            <section class="bm-panel">
                <div class="bm-panel-head bm-c-system-ind"><span class="bm-card-icon"><i class="fa-solid fa-coins" aria-hidden="true"></i></span><h2>রেমিট্যান্সের বিবরণ</h2></div>
                <div class="bm-panel-body bm-form">
                    <div class="bm-form-row">
                        <div><label class="bm-label" for="amt">টাকার পরিমাণ (BDT)</label><input id="amt" name="amount" class="form-control form-control-lg bm-mono" inputmode="decimal" value="{{ old('amount') }}" placeholder="০" required></div>
                        <div><label class="bm-label" for="fd">তারিখ</label><input id="fd" type="date" name="form_date" class="form-control form-control-lg" value="{{ old('form_date', $today) }}" required></div>
                    </div>
                    <div class="bm-words-box"><small>কথায় (নিজে থেকে হয়)</small><strong id="wBn">—</strong> <span class="bm-help" id="wEn" style="display:block"></span></div>
                    <div><label class="bm-label" for="rem">মন্তব্য <small>ঐচ্ছিক</small></label><input id="rem" name="remarks" class="form-control" maxlength="255" value="{{ old('remarks') }}"></div>
                    <fieldset class="bm-choice-group"><legend class="bm-label">অবস্থা</legend>
                        <div class="bm-cat-chips">
                            @foreach(['printed' => 'প্রিন্ট হয়েছে', 'paid' => 'পরিশোধিত', 'hold' => 'হোল্ড'] as $k => $l)
                                <span class="bm-cat-chip bm-c-system-ind"><input type="radio" name="status" id="st-{{ $k }}" value="{{ $k }}" @checked($stNow === $k)><label for="st-{{ $k }}">{{ $l }}</label></span>
                            @endforeach
                        </div>
                    </fieldset>
                    <div class="bm-form-actions">
                        <button type="submit" class="bm-btn bm-btn-primary"><i class="fa-solid fa-print" aria-hidden="true"></i> সংরক্ষণ করে প্রিন্ট</button>
                        <a href="{{ route('serviceDesk') }}" class="bm-btn bm-btn-ghost">বাতিল</a>
                    </div>
                </div>
            </section>
        </div>
        <section class="bm-panel">
            <div class="bm-panel-head bm-c-warn"><span class="bm-card-icon"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></span><h2>মনে রাখুন</h2></div>
            <div class="bm-panel-body"><ul class="bm-rules"><li>অ্যাকাউন্ট না থাকলেও চলবে।</li><li>আইডি যাচাই করে তারপর পরিশোধ করুন।</li><li>পরিশোধ হলে রেজিস্টারে "পরিশোধিত" করুন; আটকে থাকলে "হোল্ড"।</li><li>আইডি ও PIN শুধু অ্যাডমিন ও ম্যানেজার রেজিস্টারে দেখতে পাবেন।</li></ul></div>
        </section>
    </div>
    </form>
</div>
<script>
(function () {
    var amt = document.getElementById('amt'), bn = document.getElementById('wBn'), en = document.getElementById('wEn');
    var url = @json(route('serviceDeskWords')), timer = null;
    function upd() {
        var v = String(amt.value).replace(/,/g, '').trim();
        if (!(parseFloat(v) > 0)) { bn.textContent = '—'; en.textContent = ''; return; }
        fetch(url + '?amount=' + encodeURIComponent(v), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.json(); }).then(function (d) { bn.textContent = d.bn; en.textContent = d.en; });
    }
    amt.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(upd, 250); });
    upd();
})();
</script>
@endsection
