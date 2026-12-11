{{--
    নতুন ডিপিএস ও ডিপিএস পরিবর্তন — একই ফর্ম। $dps থাকলে পরিবর্তন।
--}}
@php
    use App\Support\BnFormat;
    $dps = $dps ?? null;
    $isEdit = (bool) $dps;
    $v = fn ($key, $fallback = '') => old($key, $fallback);
    $amountPresets = [500, 1000, 2000, 3000, 5000];
    $termPresets = [36 => '৩ বছর', 60 => '৫ বছর', 96 => '৮ বছর', 120 => '১০ বছর'];
    $fingers = ['1' => 'বৃদ্ধাঙ্গুল', '2' => 'তর্জনী', '3' => 'মধ্যমা', '4' => 'অনামিকা', '5' => 'কনিষ্ঠা'];
    $selFinger = $v('finger', $dps->finger ?? '');
    $selAccount = (string) $v('accountListId', $dps->account_list_id ?? '');
    $amountVal = $v('monthlyAmount', $dps ? BnFormat::amount($dps->monthly_amount) : '');
    $termVal = $v('termMonths', $dps->term_months ?? '');
@endphp

<form class="bm-panel-body bm-form" method="POST" action="{{ $isEdit ? route('dpsUpdate') : route('dpsStore') }}" data-dps-form>
    @csrf
    @if($isEdit)
        <input type="hidden" name="dpsId" value="{{ $dps->id }}">
    @endif

    @if($errors->any())
        <div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ $errors->first() }}</span></div>
    @endif

    <h3 class="bm-form-step"><span>১</span> গ্রাহক</h3>
    @php
        $acJson = $accounts->map(fn ($a) => ['id' => $a->id, 'name' => $a->acName, 'no' => $a->acNumber, 'mobile' => $a->acMobile, 'finger' => $a->acFinger])->values();
        $picked = $selAccount !== '' ? $accounts->firstWhere('id', (int) $selAccount) : null;
    @endphp
    <div class="bm-combo" data-dps-picker>
        <label class="bm-label" for="acSearch">কাস্টমার খুঁজুন <small>অ্যাকাউন্ট তালিকা থেকে · {{ BnFormat::digits($accounts->count()) }} জন</small></label>
        <input type="hidden" name="accountListId" id="accountListId" value="{{ $picked ? $picked->id : '' }}">
        <div class="bm-combo-picked" data-picked @if(!$picked) hidden @endif>
            <span class="bm-avatar bm-c-result" aria-hidden="true" data-picked-initial>{{ $picked ? mb_substr(trim($picked->acName), 0, 1) : '' }}</span>
            <span class="bm-combo-picked-text"><strong data-picked-name>{{ $picked->acName ?? '' }}</strong><small data-picked-meta>{{ $picked ? $picked->acNumber . ($picked->acMobile ? ' · ' . $picked->acMobile : '') : '' }}</small></span>
            <button type="button" class="bm-icon-btn" data-picked-clear aria-label="বাছাই বাদ দিন" title="বাছাই বাদ দিন"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
        </div>
        <div class="bm-combo-box" data-combo-box @if($picked) hidden @endif>
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <input type="search" id="acSearch" class="form-control form-control-lg" placeholder="নাম, অ্যাকাউন্ট নম্বর বা মোবাইল লিখুন" autocomplete="off"
                   role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="acResults">
            <ul class="bm-combo-list" id="acResults" role="listbox" aria-label="মিলে যাওয়া কাস্টমার" hidden></ul>
        </div>
        <p class="bm-help" data-combo-help>বাছাই করলে নাম, হিসাব নম্বর, মোবাইল আর আঙুলের ছাপ নিজে থেকে বসে যাবে। তালিকায় না থাকলে নিচে হাতে লিখুন।</p>
        <script type="application/json" data-accounts>@json($acJson)</script>
    </div>
    <div class="bm-form-row">
        <div>
            <label class="bm-label" for="customerName">গ্রাহকের নাম</label>
            <input type="text" class="form-control form-control-lg" id="customerName" name="customerName" value="{{ $v('customerName', $dps->customer_name ?? '') }}" maxlength="255" required autocomplete="off">
        </div>
        <div>
            <label class="bm-label" for="customerMobile">মোবাইল</label>
            <input type="tel" class="form-control form-control-lg bm-mono" id="customerMobile" name="customerMobile" value="{{ $v('customerMobile', $dps->customer_mobile ?? '') }}" placeholder="01XXXXXXXXX" maxlength="20" autocomplete="off">
        </div>
        <div>
            <label class="bm-label" for="savingsAcNo">সঞ্চয়ী হিসাব নম্বর <small>ঐচ্ছিক</small></label>
            <input type="text" class="form-control form-control-lg bm-mono" id="savingsAcNo" name="savingsAcNo" value="{{ $v('savingsAcNo', $dps->savings_ac_no ?? '') }}" inputmode="numeric" maxlength="30" autocomplete="off">
        </div>
    </div>

    <h3 class="bm-form-step"><span>২</span> ডিপিএসের তথ্য</h3>
    <div>
        <label class="bm-label" for="dpsNumber">ডিপিএস নম্বর <small data-dps-count></small></label>
        <input type="text" class="form-control form-control-lg bm-mono" id="dpsNumber" name="dpsNumber" value="{{ $v('dpsNumber', $dps->dps_number ?? '') }}" placeholder="ব্যাংক যে নম্বর দিয়েছে" inputmode="numeric" maxlength="30" required autocomplete="off" @unless($isEdit) autofocus @endunless>
    </div>

    <div>
        <label class="bm-label" for="monthlyAmount">মাসিক কিস্তি (টাকা)</label>
        <div class="bm-preset-row">
            <input type="text" class="form-control form-control-lg bm-mono bm-preset-input" id="monthlyAmount" name="monthlyAmount" value="{{ $amountVal }}" inputmode="decimal" required autocomplete="off">
            @foreach($amountPresets as $p)
                <button type="button" class="bm-preset" data-fill="monthlyAmount" data-value="{{ $p }}">৳ {{ BnFormat::digits(BnFormat::money($p)) }}</button>
            @endforeach
        </div>
    </div>

    <div>
        <label class="bm-label" for="termMonths">মেয়াদ (মাস)</label>
        <div class="bm-preset-row">
            <input type="number" class="form-control form-control-lg bm-mono bm-preset-input" id="termMonths" name="termMonths" value="{{ $termVal }}" min="1" max="360" required>
            @foreach($termPresets as $m => $label)
                <button type="button" class="bm-preset" data-fill="termMonths" data-value="{{ $m }}">{{ $label }}</button>
            @endforeach
        </div>
    </div>

    <div class="bm-form-row">
        <div>
            <label class="bm-label" for="openDate">খোলার তারিখ</label>
            <input type="date" class="form-control form-control-lg" id="openDate" name="openDate" value="{{ $v('openDate', $dps?->open_date?->toDateString() ?? now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
        </div>
        <div>
            <label class="bm-label" for="firstMonth">প্রথম কিস্তির মাস</label>
            <input type="month" class="form-control form-control-lg" id="firstMonth" name="firstMonth" value="{{ $v('firstMonth', $dps?->first_installment_month?->format('Y-m') ?? now()->format('Y-m')) }}" required>
        </div>
        <div>
            <label class="bm-label" for="installmentDay">প্রতি মাসে কিস্তির তারিখ <small>ঐচ্ছিক</small></label>
            <input type="number" class="form-control form-control-lg" id="installmentDay" name="installmentDay" value="{{ $v('installmentDay', $dps->installment_day ?? '') }}" min="1" max="31" placeholder="যেমন ১০">
        </div>
    </div>

    <div>
        <label class="bm-label" for="maturityAmount">মেয়াদপূর্তিতে পাবেন (টাকা) <small>ঐচ্ছিক</small></label>
        <input type="text" class="form-control form-control-lg bm-mono" id="maturityAmount" name="maturityAmount" value="{{ $v('maturityAmount', $dps && $dps->maturity_amount ? BnFormat::amount($dps->maturity_amount) : '') }}" inputmode="decimal" placeholder="ব্যাংকের চার্ট দেখে লিখুন" autocomplete="off">
        <p class="bm-help">সফটওয়্যার সুদের হিসাব করে না, কারণ হার ব্যাংক বদলায়।</p>
    </div>

    <fieldset class="bm-choice-group">
        <legend class="bm-label">যে আঙুলের ছাপ নেওয়া হয়েছে <small>ঐচ্ছিক</small></legend>
        <div class="bm-hands">
            @foreach(['L' => 'বাম হাত', 'R' => 'ডান হাত'] as $hand => $handLabel)
                <div class="bm-hand">
                    <span class="bm-hand-title"><i class="fa-regular fa-hand" aria-hidden="true" @if($hand === 'L') style="transform: scaleX(-1)" @endif></i> {{ $handLabel }}</span>
                    <div class="bm-fingers">
                        @foreach($fingers as $n => $fingerLabel)
                            @php $code = $hand . $n; @endphp
                            <div class="bm-finger">
                                <input type="radio" name="finger" id="dps-finger-{{ $code }}" value="{{ $code }}" @checked($selFinger === $code)>
                                <label for="dps-finger-{{ $code }}"><strong>{{ $code }}</strong><small>{{ $fingerLabel }}</small></label>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </fieldset>

    <h3 class="bm-form-step"><span>৩</span> নমিনি <small>ঐচ্ছিক</small></h3>
    <div class="bm-form-row">
        <div>
            <label class="bm-label" for="nomineeName">নাম</label>
            <input type="text" class="form-control form-control-lg" id="nomineeName" name="nomineeName" value="{{ $v('nomineeName', $dps->nominee_name ?? '') }}" maxlength="255" autocomplete="off">
        </div>
        <div>
            <label class="bm-label" for="nomineeRelation">সম্পর্ক</label>
            <input type="text" class="form-control form-control-lg" id="nomineeRelation" name="nomineeRelation" value="{{ $v('nomineeRelation', $dps->nominee_relation ?? '') }}" maxlength="60" placeholder="যেমন ছেলে, স্ত্রী" autocomplete="off">
        </div>
        <div>
            <label class="bm-label" for="nomineeMobile">মোবাইল</label>
            <input type="tel" class="form-control form-control-lg bm-mono" id="nomineeMobile" name="nomineeMobile" value="{{ $v('nomineeMobile', $dps->nominee_mobile ?? '') }}" maxlength="20" autocomplete="off">
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <button type="submit" class="bm-btn bm-btn-primary">
            <i class="fa-solid {{ $isEdit ? 'fa-floppy-disk' : 'fa-circle-plus' }}" aria-hidden="true"></i>
            {{ $isEdit ? 'পরিবর্তন সংরক্ষণ' : 'ডিপিএস সংরক্ষণ' }}
        </button>
        <a href="{{ $isEdit ? route('dpsShow', ['id' => $dps->id]) : route('dpsList') }}" class="bm-btn bm-btn-ghost">বাতিল</a>
    </div>
</form>

@push('scripts')
<script>
    (function () {
        var form = document.querySelector('[data-dps-form]');
        if (!form) { return; }
        var bnDigits = '০১২৩৪৫৬৭৮৯';
        var months = ['জানুয়ারি','ফেব্রুয়ারি','মার্চ','এপ্রিল','মে','জুন','জুলাই','আগস্ট','সেপ্টেম্বর','অক্টোবর','নভেম্বর','ডিসেম্বর'];
        function bn(v) { return String(v).replace(/[0-9]/g, function (d) { return bnDigits[d]; }); }
        function money(n) {
            var s = String(Math.round(n)); var last = s.slice(-3); var rest = s.slice(0, -3);
            if (rest) { rest = rest.replace(/\B(?=(\d{2})+(?!\d))/g, ','); last = rest + ',' + last; }
            return '৳ ' + bn(last);
        }
        var $ = function (id) { return document.getElementById(id); };

        // কাস্টমার খোঁজা ও বাছাই
        (function () {
            var root = form.querySelector('[data-dps-picker]');
            var data = JSON.parse(root.querySelector('[data-accounts]').textContent || '[]');
            var input = document.getElementById('acSearch');
            var list = document.getElementById('acResults');
            var hidden = document.getElementById('accountListId');
            var box = root.querySelector('[data-combo-box]');
            var picked = root.querySelector('[data-picked]');
            var active = -1, shown = [];
            var toLatin = function (v) { return String(v || '').replace(/[০-৯]/g, function (d) { return bnDigits.indexOf(d); }); };
            var norm = function (v) { return toLatin(v).toLowerCase().replace(/\s+/g, ' ').trim(); };
            var esc = function (v) { return String(v || '').replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); };
            data.forEach(function (a) { a._key = norm(a.name) + ' ' + norm(a.no) + ' ' + norm(a.mobile); });

            function close() { list.hidden = true; input.setAttribute('aria-expanded', 'false'); input.removeAttribute('aria-activedescendant'); active = -1; }
            function render() {
                var q = norm(input.value);
                if (!q) { close(); return; }
                var digits = q.replace(/[^0-9]/g, '');
                shown = data.filter(function (a) {
                    return q.split(' ').every(function (w) { return a._key.indexOf(w) !== -1; })
                        || (digits.length >= 3 && (String(a.no || '').indexOf(digits) !== -1 || String(a.mobile || '').indexOf(digits) !== -1));
                }).slice(0, 8);
                if (!shown.length) {
                    list.innerHTML = '<li class="bm-combo-empty">কেউ মেলেনি। নিচে হাতে লিখে ডিপিএস খুলতে পারেন।</li>';
                } else {
                    list.innerHTML = shown.map(function (a, i) {
                        return '<li role="option" id="ac-opt-' + i + '" data-i="' + i + '" aria-selected="false"><span class="bm-avatar bm-c-result" aria-hidden="true">' + esc(String(a.name || '').trim().charAt(0)) + '</span><span><strong>' + esc(a.name) + '</strong><small>' + esc(a.no) + (a.mobile ? ' · ' + esc(a.mobile) : '') + '</small></span></li>';
                    }).join('');
                }
                list.hidden = false; input.setAttribute('aria-expanded', 'true'); active = -1;
            }
            function highlight(i) {
                var items = list.querySelectorAll('[role=option]');
                items.forEach(function (el, k) { el.classList.toggle('is-active', k === i); el.setAttribute('aria-selected', k === i ? 'true' : 'false'); });
                if (items[i]) { items[i].scrollIntoView({ block: 'nearest' }); input.setAttribute('aria-activedescendant', items[i].id); }
                active = i;
            }
            function choose(a) {
                hidden.value = a.id;
                $('customerName').value = a.name || '';
                $('customerMobile').value = a.mobile || '';
                $('savingsAcNo').value = a.no || '';
                if (a.finger) { var r = document.getElementById('dps-finger-' + a.finger); if (r) { r.checked = true; } }
                root.querySelector('[data-picked-initial]').textContent = String(a.name || '').trim().charAt(0);
                root.querySelector('[data-picked-name]').textContent = a.name || '';
                root.querySelector('[data-picked-meta]').textContent = (a.no || '') + (a.mobile ? ' · ' + a.mobile : '');
                picked.hidden = false; box.hidden = true; input.value = ''; close();
                update();
            }
            input.addEventListener('input', render);
            input.addEventListener('keydown', function (e) {
                var n = list.querySelectorAll('[role=option]').length;
                if (e.key === 'ArrowDown' && n) { e.preventDefault(); highlight(Math.min(active + 1, n - 1)); }
                else if (e.key === 'ArrowUp' && n) { e.preventDefault(); highlight(Math.max(active - 1, 0)); }
                else if (e.key === 'Enter') { if (!list.hidden && shown.length) { e.preventDefault(); choose(shown[active >= 0 ? active : 0]); } }
                else if (e.key === 'Escape') { close(); }
            });
            list.addEventListener('mousedown', function (e) {
                var li = e.target.closest('[role=option]');
                if (li) { e.preventDefault(); choose(shown[+li.dataset.i]); }
            });
            input.addEventListener('blur', function () { setTimeout(close, 120); });
            root.querySelector('[data-picked-clear]').addEventListener('click', function () {
                hidden.value = ''; picked.hidden = true; box.hidden = false; input.focus();
            });
        })();

        // দ্রুত বাছাইয়ের বাটন
        form.querySelectorAll('[data-fill]').forEach(function (b) {
            b.addEventListener('click', function () { $(b.dataset.fill).value = b.dataset.value; update(); });
        });

        // ডিপিএস নম্বরে শুধু সংখ্যা
        var no = $('dpsNumber'); var count = form.querySelector('[data-dps-count]');
        no.addEventListener('input', function () { no.value = no.value.replace(/[^0-9]/g, ''); update(); });

        // সারসংক্ষেপ
        function update() {
            count.textContent = no.value ? bn(no.value.length) + ' সংখ্যা' : '';
            form.querySelectorAll('[data-fill]').forEach(function (b) {
                b.classList.toggle('is-active', String($(b.dataset.fill).value).replace(/,/g, '') === b.dataset.value);
            });
            var amt = parseFloat(String($('monthlyAmount').value).replace(/,/g, '')) || 0;
            var term = parseInt($('termMonths').value, 10) || 0;
            var first = $('firstMonth').value; var day = parseInt($('installmentDay').value, 10) || 0;
            var set = function (key, text) { var el = document.querySelector('[data-sum="' + key + '"]'); if (el) { el.textContent = text; } };
            set('name', $('customerName').value || '—');
            set('amount', amt ? money(amt) : '—');
            set('term', term ? (term % 12 === 0 ? bn(term / 12) + ' বছর' : bn(term) + ' মাস') + ' · ' + bn(term) + ' কিস্তি' : '—');
            set('total', amt && term ? money(amt * term) : '—');
            if (first && term) {
                var p = first.split('-'); var y = +p[0]; var m = +p[1] - 1;
                var last = new Date(y, m + term - 1, 1); var mat = new Date(y, m + term, 1);
                var dim = new Date(mat.getFullYear(), mat.getMonth() + 1, 0).getDate();
                set('first', months[m] + ' ' + bn(y));
                set('last', months[last.getMonth()] + ' ' + bn(last.getFullYear()));
                set('maturity', (day ? bn(Math.min(day, dim)) + ' ' : '') + months[mat.getMonth()] + ' ' + bn(mat.getFullYear()));
            } else { set('first', '—'); set('last', '—'); set('maturity', '—'); }
        }
        form.addEventListener('input', update);
        update();
    })();
</script>
@endpush
