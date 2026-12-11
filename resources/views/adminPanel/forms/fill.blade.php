@extends('adminPanel.include')
@php
    use App\Models\AccountForm;
    use App\Support\BnFormat;
    [$typeLabel, $typeEn, $typeIcon, $typePal] = AccountForm::TYPES[$type];
    $isAtm = str_starts_with($type, 'atm_');
    $landscape = $type === 'cheque';
    $sheet = $isAtm ? 'atm' : $type;
    $reasons = ['Card damaged', 'Card lost', 'Card stolen', 'Card expired', 'Name correction'];
@endphp
@section('calculasTitle') {{ $typeLabel }} — {{ $account->acName }} @endsection
@section('calculasBody')
<div class="bm-page bm-c-{{ $typePal }}">
    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid {{ $typeIcon }}" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>{{ $typeLabel }}</h1>
            <p>{{ $account->acName }} · <span class="bm-mono">{{ $account->acNumber }}</span> — বামে তথ্য দিন, ডানে প্রিন্টের হুবহু চেহারা দেখুন।</p>
        </div>
        <div class="bm-head-actions">
            <a href="{{ route('accountForms', ['id' => $account->id]) }}" class="bm-btn bm-btn-ghost bm-btn-sm"><i class="fa-solid fa-file-signature" aria-hidden="true"></i> ফর্ম ও আবেদন</a>
        </div>
    </header>

    @if($errors->any())
        <div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ $errors->first() }}</span></div>
    @endif

    <div class="bm-fill-layout">
        <section class="bm-panel">
            <div class="bm-panel-head bm-c-{{ $typePal }}">
                <span class="bm-card-icon"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></span>
                <h2>তথ্য পূরণ</h2>
            </div>
            <form class="bm-panel-body bm-form" method="POST" action="{{ route('accountFormStore', ['id' => $account->id, 'type' => $type]) }}" data-fill-form>
                @csrf
                @if($isAtm)
                    <fieldset class="bm-choice-group">
                        <legend class="bm-label">কী ধরনের আবেদন</legend>
                        <div class="bm-choice-grid bm-choice-grid-2">
                            <div class="bm-choice bm-c-student">
                                <input type="radio" id="kind-new" name="kindNav" @checked($type === 'atm_new') onchange="location.href='{{ route('accountFormFill', ['id' => $account->id, 'type' => 'atm_new']) }}'">
                                <label for="kind-new"><span class="bm-choice-icon"><i class="fa-solid fa-credit-card" aria-hidden="true"></i></span><span><strong>নতুন কার্ড</strong><small>New Apply</small></span></label>
                            </div>
                            <div class="bm-choice bm-c-result">
                                <input type="radio" id="kind-rep" name="kindNav" @checked($type === 'atm_replace') onchange="location.href='{{ route('accountFormFill', ['id' => $account->id, 'type' => 'atm_replace']) }}'">
                                <label for="kind-rep"><span class="bm-choice-icon"><i class="fa-solid fa-arrows-rotate" aria-hidden="true"></i></span><span><strong>রিপ্লেস কার্ড</strong><small>Cancel / Replace</small></span></label>
                            </div>
                        </div>
                    </fieldset>
                @endif

                <dl class="bm-dl bm-dl-box">
                    <dt>অ্যাকাউন্ট</dt><dd class="bm-mono">{{ $f['acno'] }}</dd>
                    <dt>নাম</dt><dd>{{ $f['name'] }}</dd>
                    <dt>মোবাইল</dt><dd class="bm-mono">{{ $f['mobile'] ?: '—' }}</dd>
                    @if($isAtm)<dt>ম্যানেজার ব্রাঞ্চ</dt><dd>{{ $f['managerBranch'] }}</dd>@endif
                    @if(!$isAtm)<dt>আউটলেট</dt><dd>{{ $f['outlet'] }}</dd>@endif
                </dl>

                <div class="bm-form-row">
                    <div>
                        <label class="bm-label" for="formDate">তারিখ</label>
                        <input type="date" class="form-control form-control-lg" id="formDate" name="formDate" value="{{ old('formDate', now()->toDateString()) }}" required data-f="date">
                    </div>
                    @if($isAtm)
                        <div>
                            <label class="bm-label" for="branch">রিসিভিং ব্রাঞ্চ কোড <small>সেটিংসের ডিফল্ট</small></label>
                            <div class="bm-input-reset">
                                <input type="text" class="form-control form-control-lg bm-mono" id="branch" name="branch" value="{{ old('branch', $f['branch']) }}" maxlength="30" required data-f="branch" autocomplete="off">
                                <button type="button" class="bm-btn bm-btn-ghost bm-btn-sm" data-reset="branch" data-value="{{ $defaults['branch'] }}">ডিফল্টে ফেরত</button>
                            </div>
                            <p class="bm-help">শুধু ব্রাঞ্চের কোড। ফর্মের উপরে ডান কোণে বড় করে আর ঘরের ভেতরে হাইলাইট হয়ে আসবে।</p>
                        </div>
                    @endif
                </div>

                @if($isAtm)
                    <div>
                        <label class="bm-label" for="cardName">কার্ডে ছাপার নাম <small data-count="cardName"></small></label>
                        <input type="text" class="form-control form-control-lg bm-mono" id="cardName" name="cardName" value="{{ old('cardName', $f['cardName']) }}" maxlength="22" required data-f="cardName" autocomplete="off">
                        <p class="bm-help">বড় হাতের ইংরেজি অক্ষরে ঘরে ঘরে বসবে, সর্বোচ্চ ২২ অক্ষর।</p>
                    </div>
                    @if($type === 'atm_replace')
                        <div>
                            <label class="bm-label" for="oldCard">পুরোনো কার্ডের নম্বর <small data-count="oldCard"></small></label>
                            <input type="text" class="form-control form-control-lg bm-mono" id="oldCard" name="oldCard" value="{{ old('oldCard') }}" inputmode="numeric" maxlength="19" data-f="oldCard" autocomplete="off">
                        </div>
                        <div>
                            <label class="bm-label" for="reason">রিপ্লেসের কারণ</label>
                            <div class="bm-quick-notes mb-2">
                                @foreach($reasons as $r)<button type="button" data-fill-text="reason" data-value="{{ $r }}">{{ $r }}</button>@endforeach
                            </div>
                            <input type="text" class="form-control form-control-lg" id="reason" name="reason" value="{{ old('reason') }}" maxlength="60" data-f="reason" autocomplete="off">
                        </div>
                    @endif
                @endif

                @if($type === 'cheque')
                    <div>
                        <label class="bm-label" for="leaves">পাতার সংখ্যা</label>
                        <div class="bm-preset-row">
                            <input type="number" class="form-control form-control-lg bm-mono bm-preset-input" id="leaves" name="leaves" value="{{ old('leaves', $f['leaves']) }}" min="1" max="500" required data-f="leaves">
                            @foreach([20, 50, 100] as $n)
                                <button type="button" class="bm-preset" data-fill="leaves" data-value="{{ $n }}">{{ BnFormat::digits($n) }} পাতা</button>
                            @endforeach
                        </div>
                    </div>
                    <div class="bm-form-row">
                        <div>
                            <label class="bm-label" for="base">প্রসেসিং / বেস ব্রাঞ্চ</label>
                            <input type="text" class="form-control form-control-lg" id="base" name="base" value="{{ old('base', $f['base']) }}" maxlength="60" required data-f="base">
                        </div>
                        <div>
                            <label class="bm-label" for="collection">কালেকশন ব্রাঞ্চ <small>সেটিংসের ডিফল্ট</small></label>
                            <div class="bm-input-reset">
                                <input type="text" class="form-control form-control-lg" id="collection" name="collection" value="{{ old('collection', $f['collection']) }}" maxlength="60" required data-f="collection">
                                <button type="button" class="bm-btn bm-btn-ghost bm-btn-sm" data-reset="collection" data-value="{{ $defaults['collection'] }}">ডিফল্টে ফেরত</button>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="bm-btn bm-btn-primary"><i class="fa-solid fa-print" aria-hidden="true"></i> প্রিন্ট করুন ও রেজিস্টারে তুলুন</button>
                    <a href="{{ route('accountForms', ['id' => $account->id]) }}" class="bm-btn bm-btn-ghost">বাতিল</a>
                </div>
                <p class="bm-help mb-0">প্রিন্ট দিলে রেজিস্টারে "প্রিন্ট হয়েছে" অবস্থায় একটা রেকর্ড উঠবে। পরে রেজিস্টার থেকে আবার প্রিন্ট করা যাবে।</p>
            </form>
        </section>

        <section class="bm-panel">
            <div class="bm-panel-head bm-c-{{ $typePal }}">
                <span class="bm-card-icon"><i class="fa-solid fa-eye" aria-hidden="true"></i></span>
                <h2>প্রিভিউ — A4 {{ $landscape ? 'আড়াআড়ি' : 'খাড়া' }}</h2>
                <span class="bm-chip">লিখলেই বদলায়</span>
            </div>
            <div class="bm-panel-body bm-sheet-preview" data-sheet-preview data-w="{{ $landscape ? 1123 : 794 }}" data-h="{{ $landscape ? 794 : 1123 }}">
                <div class="bm-sheet-frame"><div class="bm-sheet-scale">@include('adminPanel.forms.sheets.' . $sheet, ['f' => $f])</div></div>
            </div>
        </section>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        var form = document.querySelector('[data-fill-form]');
        var preview = document.querySelector('[data-sheet-preview]');
        if (!form || !preview) { return; }
        var bn = function (v) { return String(v).replace(/[0-9]/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }); };
        var $ = function (id) { return document.getElementById(id); };

        // প্রিভিউর মাপ
        var frame = preview.querySelector('.bm-sheet-frame'), scaler = preview.querySelector('.bm-sheet-scale');
        var W = +preview.dataset.w, H = +preview.dataset.h;
        function fit() {
            var avail = preview.clientWidth - 2 * parseFloat(getComputedStyle(preview).paddingLeft || 0);
            var s = Math.min(1, avail / W);
            scaler.style.transform = 'scale(' + s + ')';
            frame.style.width = (W * s) + 'px';
            frame.style.height = (H * s) + 'px';
        }
        window.addEventListener('resize', fit); fit();

        function setText(key, value) { preview.querySelectorAll('[data-bind="' + key + '"]').forEach(function (el) { el.textContent = value; }); }
        function setBoxes(key, value) {
            var chars = Array.from(String(value || '').toUpperCase());
            preview.querySelectorAll('[data-boxes="' + key + '"]').forEach(function (wrap) {
                Array.from(wrap.children).forEach(function (cell, i) { var ch = chars[i] || ''; cell.textContent = ch === ' ' ? '' : ch; });
            });
        }
        function setCheck(key, on) { preview.querySelectorAll('[data-check="' + key + '"]').forEach(function (el) { el.textContent = on ? '☑' : '☐'; }); }

        function update() {
            var d = $('formDate');
            if (d && d.value) { var p = d.value.split('-'); var txt = p[2] + '/' + p[1] + '/' + p[0]; setText('date', txt); setText('dateBn', bn(txt)); }
            ['branch', 'reason', 'base', 'collection'].forEach(function (k) { var el = $(k); if (el) { setText(k, el.value.trim()); } });
            var cn = $('cardName');
            if (cn) {
                var clean = cn.value.toUpperCase().replace(/[^A-Z .'\-]/g, '');
                if (clean !== cn.value) { var pos = cn.selectionStart; cn.value = clean; try { cn.setSelectionRange(pos, pos); } catch (e) {} }
                setBoxes('cardName', clean);
                form.querySelector('[data-count="cardName"]').textContent = bn(clean.length) + ' / ২২ অক্ষর';
            }
            var oc = $('oldCard');
            if (oc) {
                var digits = oc.value.replace(/\D/g, '').slice(0, 16);
                setBoxes('oldCard', digits);
                form.querySelector('[data-count="oldCard"]').textContent = bn(digits.length) + ' / ১৬ সংখ্যা';
            }
            var lv = $('leaves');
            if (lv) {
                var n = parseInt(lv.value, 10) || 0;
                setCheck('l20', n === 20); setCheck('l50', n === 50); setCheck('l100', n === 100);
                var std = [20, 50, 100].indexOf(n) !== -1;
                preview.querySelectorAll('[data-other-leaves]').forEach(function (el) { el.hidden = std || !n; });
                setText('leaves', n);
                form.querySelectorAll('[data-fill="leaves"]').forEach(function (b) { b.classList.toggle('is-active', +b.dataset.value === n); });
            }
            form.querySelectorAll('[data-fill-text]').forEach(function (b) { b.classList.toggle('is-active', $(b.dataset.fillText).value === b.dataset.value); });
        }
        form.addEventListener('input', update);
        form.querySelectorAll('[data-reset]').forEach(function (b) { b.addEventListener('click', function () { $(b.dataset.reset).value = b.dataset.value; update(); }); });
        form.querySelectorAll('[data-fill]').forEach(function (b) { b.addEventListener('click', function () { $(b.dataset.fill).value = b.dataset.value; update(); }); });
        form.querySelectorAll('[data-fill-text]').forEach(function (b) { b.addEventListener('click', function () { $(b.dataset.fillText).value = b.dataset.value; update(); }); });
        update();
    })();
</script>
@endpush
@endsection
