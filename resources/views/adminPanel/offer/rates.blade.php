@extends('adminPanel.include')
@section('calculasTitle') অফার লেটারের রেট @endsection
@section('calculasBody')
@php
    use App\Support\BnFormat;
    $bn = fn ($v) => BnFormat::digits($v);
    $old = fn ($key, $fallback) => old($key, $fallback);
    $instText = old('installments', implode(', ', $s['dps_installments']));
    $hlText = old('highlight', implode(', ', $s['dps_highlight']));
    $txt = fn ($k) => old("text.$k", $s['texts'][$k]);
@endphp
<div class="bm-page bm-c-warn">
    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid fa-percent" aria-hidden="true"></i></span>
        <div class="bm-head-copy"><h1>অফার লেটারের রেট</h1><p>এখানে শুধু রেট বদলান — লেটারের সব কিস্তি ও মেয়াদপূর্তির অঙ্ক নিজে থেকে হিসাব হয়ে বসবে।</p></div>
        <div class="bm-head-actions"><a class="bm-btn bm-btn-ghost bm-btn-sm" href="{{ route('offerLetter') }}" target="_blank" rel="noopener"><i class="fa-solid fa-file-lines" aria-hidden="true"></i> লেটার দেখুন ও প্রিন্ট</a></div>
    </header>
    @if(session()->has('success'))<div class="alert alert-success mb-0"><i class="fa-solid fa-circle-check"></i> <span>{{ session('success') }}</span></div>@endif
    @if(session()->has('error'))<div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ session('error') }}</span></div>@endif
    @if($errors->any())<div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ $errors->first() }}</span></div>@endif

    <form method="POST" action="{{ route('offerLetterRatesSave') }}" class="bm-form" data-offer-form>@csrf
        <section class="bm-panel">
            <div class="bm-panel-head bm-c-result"><span class="bm-card-icon"><i class="fa-solid fa-piggy-bank" aria-hidden="true"></i></span><h2>ডিপিএস (ডিপোজিট প্লাস স্কীম)</h2></div>
            <div class="bm-panel-body bm-form">
                <div>
                    <span class="bm-label">মেয়াদ ও বার্ষিক রেট <small>খালি রাখা সারি বাদ যাবে · সর্বোচ্চ {{ $bn(count($tenures)) }}টি মেয়াদ</small></span>
                    <div class="bm-table-wrap"><table class="bm-table" style="max-width:520px">
                        <thead><tr><th scope="col">মেয়াদ (বছর)</th><th scope="col">বার্ষিক রেট (%)</th><th scope="col">১,০০০ টাকা কিস্তিতে মেয়াদশেষে</th></tr></thead>
                        <tbody>
                        @foreach($tenures as $i => $t)
                            <tr>
                                <td><input type="text" inputmode="numeric" name="tenure_years[]" value="{{ old("tenure_years.$i", $t['years']) }}" class="form-control bm-mono" maxlength="2" aria-label="মেয়াদ {{ $bn($i + 1) }} (বছর)" data-years></td>
                                <td><input type="text" inputmode="decimal" name="tenure_rate[]" value="{{ old("tenure_rate.$i", $t['rate'] === '' ? '' : rtrim(rtrim(number_format((float) $t['rate'], 4, '.', ''), '0'), '.')) }}" class="form-control bm-mono" maxlength="7" aria-label="রেট {{ $bn($i + 1) }} (%)" data-rate></td>
                                <td class="bm-mono"><strong data-sample>—</strong></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table></div>
                    <p class="bm-help">রেট ব্যাংকের দেওয়া বার্ষিক রেট (যেমন ৯.৫)। কিস্তি প্রতি মাসের শেষে জমা ধরে মাসিক চক্রবৃদ্ধি হারে মেয়াদপূর্তির টাকা হিসাব হয় — আগের লেটারের সব অঙ্ক ৯.৫% রেটে হুবহু মেলে।</p>
                </div>
                <div class="bm-form-row">
                    <div><label class="bm-label" for="installments">মাসিক কিস্তির তালিকা <small>কমা দিয়ে আলাদা করুন</small></label>
                        <textarea id="installments" name="installments" rows="3" class="form-control bm-mono" required>{{ $instText }}</textarea></div>
                    <div><label class="bm-label" for="highlight">যে কিস্তির সারি মোটা হবে <small>ঐচ্ছিক</small></label>
                        <textarea id="highlight" name="highlight" rows="3" class="form-control bm-mono">{{ $hlText }}</textarea></div>
                </div>
            </div>
        </section>

        <section class="bm-panel">
            <div class="bm-panel-head bm-c-finance"><span class="bm-card-icon"><i class="fa-solid fa-vault" aria-hidden="true"></i></span><h2>এফডিআর (ফিক্সড ডিপোজিট)</h2></div>
            <div class="bm-panel-body bm-form">
                <div class="bm-table-wrap"><table class="bm-table">
                    <thead><tr><th scope="col">মেয়াদ (লেটারে যে নাম দেখাবে)</th><th scope="col">মুনাফার হার (%)</th><th scope="col">নমুনা টাকায় মাসিক মুনাফা</th></tr></thead>
                    <tbody>
                    @foreach($fdr as $i => $f)
                        <tr>
                            <td><input type="text" name="fdr_label[]" value="{{ old("fdr_label.$i", $f['label']) }}" class="form-control" maxlength="60" aria-label="এফডিআর সারি {{ $bn($i + 1) }} — নাম"></td>
                            <td><input type="text" inputmode="decimal" name="fdr_rate[]" value="{{ old("fdr_rate.$i", $f['rate'] === '' ? '' : rtrim(rtrim(number_format((float) $f['rate'], 4, '.', ''), '0'), '.')) }}" class="form-control bm-mono" maxlength="7" style="max-width:110px" aria-label="এফডিআর সারি {{ $bn($i + 1) }} — রেট" data-frate></td>
                            <td class="bm-mono"><strong data-fprofit>—</strong></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
                <div style="max-width:320px"><label class="bm-label" for="fdr_base">নমুনা জমার পরিমাণ (টাকা)</label>
                    <input type="text" inputmode="numeric" id="fdr_base" name="fdr_base" value="{{ old('fdr_base', $s['fdr_base']) }}" class="form-control bm-mono" maxlength="11" required data-fbase></div>
                <p class="bm-help">অফিসের বোর্ডের মতো: নমুনা জমার মাসিক মুনাফা = জমা × রেট ÷ ১২ (যেমন ১,০০,০০০ টাকায় ৬.১০% হলে ৫০৮ টাকা)।</p>
            </div>
        </section>

        <section class="bm-panel">
            <details @if($errors->has('text.*')) open @endif>
                <summary class="bm-panel-head bm-c-academic" style="cursor:pointer"><span class="bm-card-icon"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></span><h2>লেটারের লেখা <small style="font-weight:400">দরকার হলে বদলান</small></h2></summary>
                <div class="bm-panel-body bm-form">
                    <div><label class="bm-label" for="t_bank">ব্যাংকের নাম <small>হেডারে সবচেয়ে বড় করে ছাপা হয়</small></label><input type="text" id="t_bank" name="text[bank_name]" class="form-control form-control-lg" maxlength="120" value="{{ $txt('bank_name') }}"></div>
                    <div><label class="bm-label" for="t_branch">হেডারের শাখার লাইন</label><input type="text" id="t_branch" name="text[branch_line]" class="form-control" maxlength="200" value="{{ $txt('branch_line') }}"></div>
                    <div><label class="bm-label" for="t_contact">হেডারের যোগাযোগ লাইন <small>খালি রাখলে সেটিংসের মোবাইল ও ই-মেইল বসবে</small></label><input type="text" id="t_contact" name="text[contact]" class="form-control" maxlength="200" value="{{ old('text.contact', $s['texts']['contact']) }}"></div>
                    <div><label class="bm-label" for="t_help">হেল্প লাইন নম্বর <small>হেডার ও নিচের ব্যান্ডে</small></label><input type="text" id="t_help" name="text[helpline]" class="form-control bm-mono" maxlength="40" value="{{ $txt('helpline') }}"></div>
                    <div><label class="bm-label" for="t_intro">শুরুর অনুচ্ছেদ</label><textarea id="t_intro" name="text[intro]" rows="4" class="form-control">{{ $txt('intro') }}</textarea></div>
                    <div><label class="bm-label" for="t_benefits">একাউন্টের সুবিধাসমূহ <small>প্রতি লাইনে একটি</small></label><textarea id="t_benefits" name="text[benefits]" rows="7" class="form-control">{{ $txt('benefits') }}</textarea></div>
                    <div><label class="bm-label" for="t_docs">প্রয়োজনীয় কাগজপত্র <small>প্রতি লাইনে একটি</small></label><textarea id="t_docs" name="text[documents]" rows="4" class="form-control">{{ $txt('documents') }}</textarea></div>
                    <div><label class="bm-label" for="t_closing">শেষের অনুরোধ</label><textarea id="t_closing" name="text[closing]" rows="3" class="form-control">{{ $txt('closing') }}</textarea></div>
                    <div><label class="bm-label" for="t_exnote">আবগারি শুল্কের নোট</label><input type="text" id="t_exnote" name="text[excise_note]" class="form-control" maxlength="200" value="{{ $txt('excise_note') }}"></div>
                    <div><label class="bm-label" for="t_excise">আবগারি শুল্কের ছক <small>প্রতি লাইনে একটি: স্থিতির পরিমাণ | শুল্ক</small></label><textarea id="t_excise" name="text[excise]" rows="8" class="form-control bm-mono">{{ $txt('excise') }}</textarea></div>
                    <div><label class="bm-label" for="t_disc">এফডিআরের নিচের নোট</label><textarea id="t_disc" name="text[disclaimer]" rows="2" class="form-control">{{ $txt('disclaimer') }}</textarea></div>
                    <div class="bm-form-row">
                        <div><label class="bm-label" for="t_aname">কর্তৃপক্ষের নাম <small>স্বাক্ষরের নিচে</small></label><input type="text" id="t_aname" name="text[authority_name]" class="form-control" maxlength="120" value="{{ $txt('authority_name') }}"></div>
                        <div><label class="bm-label" for="t_atitle">পদবি</label><input type="text" id="t_atitle" name="text[authority_title]" class="form-control" maxlength="80" value="{{ $txt('authority_title') }}"></div>
                    </div>
                    <div><label class="bm-label" for="t_addr">নিচের ঠিকানা</label><input type="text" id="t_addr" name="text[address]" class="form-control" maxlength="200" value="{{ $txt('address') }}"></div>
                    <div><label class="bm-label" for="t_slogan">নিচের স্লোগান</label><input type="text" id="t_slogan" name="text[slogan]" class="form-control" maxlength="120" value="{{ $txt('slogan') }}"></div>
                    <p class="bm-help">কোনো লেখা মুছে খালি রাখলে আগের স্বাভাবিক লেখা ফিরে আসে।</p>
                </div>
            </details>
        </section>

        <div><button type="submit" class="bm-btn bm-btn-primary"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> রেট সংরক্ষণ করুন</button></div>
    </form>
</div>
<script>
(function () {
    var form = document.querySelector('[data-offer-form]'); if (!form) return;
    var BN = '০১২৩৪৫৬৭৮৯';
    var toEn = function (v) { return String(v || '').replace(/[০-৯]/g, function (d) { return BN.indexOf(d); }).replace(/,/g, '').trim(); };
    var bn = function (n) { var s = String(Math.round(n)), r = s.length > 3 ? s.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',') + ',' + s.slice(-3) : s; return r.replace(/\d/g, function (d) { return BN[d]; }); };
    function dps() {
        form.querySelectorAll('tbody tr').forEach(function (tr) {
            var y = tr.querySelector('[data-years]'), r = tr.querySelector('[data-rate]'), out = tr.querySelector('[data-sample]');
            if (!y || !out) return;
            var yy = parseFloat(toEn(y.value)), rr = parseFloat(toEn(r.value));
            if (!(yy > 0) || !(rr > 0)) { out.textContent = '—'; return; }
            var i = rr / 1200, n = yy * 12;
            out.textContent = bn(1000 * (1 + i) * (Math.pow(1 + i, n) - 1) / i) + ' টাকা';
        });
    }
    function fdr() {
        var base = parseFloat(toEn((form.querySelector('[data-fbase]') || {}).value));
        form.querySelectorAll('tbody tr').forEach(function (tr) {
            var r = tr.querySelector('[data-frate]'), out = tr.querySelector('[data-fprofit]');
            if (!r || !out) return;
            var rr = parseFloat(toEn(r.value));
            if (!(base > 0) || !(rr > 0)) { out.textContent = '—'; return; }
            out.textContent = bn(base * rr / 1200) + ' টাকা';
        });
    }
    form.addEventListener('input', function () { dps(); fdr(); });
    dps(); fdr();
})();
</script>
@endsection
