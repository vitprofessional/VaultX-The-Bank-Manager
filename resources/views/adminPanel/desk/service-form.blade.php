@extends('adminPanel.include')
@section('calculasTitle') নতুন সেবা আবেদন @endsection
@section('calculasBody')
@php
    use App\Support\BnFormat;
    use App\Models\ServiceRequest;
    $bn = fn ($v) => BnFormat::digits($v);
    $oldServices = (array) old('services', []);
    $oldAtt = (array) old('attachments', []);
    $manualDps = filled(old('dps_text')) || $errors->has('dps_text');
@endphp
<div class="bm-page bm-c-teacher">
    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid fa-file-lines" aria-hidden="true"></i></span>
        <div class="bm-head-copy"><h1>নতুন সেবা আবেদন</h1><p>গ্রাহকের তথ্য আপনা-আপনি বসে যাবে। শুধু সেবায় টিক দিন।</p></div>
        <div class="bm-head-actions"><a class="bm-btn bm-btn-ghost bm-btn-sm" href="{{ route('serviceDesk') }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> হাব</a></div>
    </header>

    @if($errors->any())<div class="alert alert-danger mb-0" role="alert"><i class="fa-solid fa-circle-exclamation"></i> <span>@foreach($errors->all() as $e){{ $e }}@if(!$loop->last)<br>@endif @endforeach</span></div>@endif

    <form method="POST" action="{{ route('serviceRequestStore') }}" id="svcForm">
    @csrf
    <div class="bm-layout bm-layout-main">
        <div class="bm-stack">
            <section class="bm-panel">
                <div class="bm-panel-head bm-c-teacher"><span class="bm-card-icon"><i class="fa-solid fa-user" aria-hidden="true"></i></span><h2>গ্রাহক</h2></div>
                <div class="bm-panel-body bm-form">
                    <div class="bm-pick">
                        <label class="bm-label" for="custQ">গ্রাহক খুঁজুন</label>
                        <input type="search" id="custQ" class="form-control form-control-lg" autocomplete="off" placeholder="নাম, অ্যাকাউন্ট নম্বর বা মোবাইল (কমপক্ষে ২ অক্ষর)" aria-controls="custList" aria-expanded="false">
                        <ul class="bm-pick-list" id="custList" role="listbox" hidden></ul>
                        <div class="bm-help" id="custHelp">খুঁজে তালিকা থেকে বেছে নিন।</div>
                    </div>
                    <input type="hidden" name="account_list_id" id="accId" value="{{ old('account_list_id', $account->id ?? '') }}">
                    <div class="bm-form-row" style="grid-template-columns:repeat(3,minmax(0,1fr))">
                        <div><label class="bm-label" for="cName">গ্রাহকের নাম</label><input id="cName" class="form-control" readonly value="{{ $account->acName ?? '' }}"></div>
                        <div><label class="bm-label" for="cNo">অ্যাকাউন্ট নম্বর</label><input id="cNo" class="form-control bm-mono" readonly value="{{ $account ? BnFormat::accountNo($account->acNumber) : '' }}"></div>
                        <div><label class="bm-label" for="cMob">মোবাইল নম্বর</label><input id="cMob" class="form-control bm-mono" readonly value="{{ $account->acMobile ?? '' }}"></div>
                    </div>
                </div>
            </section>

            <section class="bm-panel">
                <div class="bm-panel-head bm-c-teacher"><span class="bm-card-icon"><i class="fa-solid fa-list-check" aria-hidden="true"></i></span><h2>যে সেবাটি নিতে চান (টিক দিন)</h2></div>
                <div class="bm-panel-body bm-form">
                    @foreach(ServiceRequest::SERVICES as $key => [$label, $icon])
                        <label class="bm-check bm-c-teacher"><input type="checkbox" name="services[]" value="{{ $key }}" @checked(in_array($key, $oldServices, true)) @if($key === 'dps_close') id="svcDps" @endif><span><strong>{{ $label }}</strong></span></label>
                    @endforeach
                    <div id="dpsBox" class="bm-dps-box" hidden>
                        <label class="bm-label" for="dpsSel">এই গ্রাহকের ডিপিএস</label>
                        <select id="dpsSel" name="dps_account_id" class="form-select form-select-lg"><option value="">— ডিপিএস বেছে নিন —</option></select>
                        <label class="bm-check bm-c-teacher mt-2"><input type="checkbox" id="dpsManual" @checked($manualDps)><span><strong>তালিকায় নেই — হাতে লিখব</strong><small>সিস্টেমের ডিপিএস রেকর্ডে কিছু বদলাবে না, শুধু ফর্মে লেখা যাবে</small></span></label>
                        <div id="dpsTextBox" class="mt-2" hidden><label class="bm-label" for="dpsText">ডিপিএস / এফডিআর নম্বর ও বিবরণ</label><input type="text" id="dpsText" name="dps_text" class="form-control" maxlength="120" value="{{ old('dps_text') }}" placeholder="যেমন ডিপিএস নম্বর, মাসিক টাকা, মেয়াদ"></div>
                    </div>
                </div>
            </section>

            <section class="bm-panel">
                <div class="bm-panel-head bm-c-teacher"><span class="bm-card-icon"><i class="fa-solid fa-paperclip" aria-hidden="true"></i></span><h2>সংযুক্ত কাগজ / পরিচয়পত্র <small class="bm-help ms-2">প্রযোজ্য ক্ষেত্রে</small></h2></div>
                <div class="bm-panel-body bm-form">
                    <div class="d-flex gap-2 flex-wrap">
                        @foreach(ServiceRequest::ATTACHMENTS as $key => $label)
                            <label class="bm-check bm-c-teacher"><input type="checkbox" name="attachments[]" value="{{ $key }}" @checked(in_array($key, $oldAtt, true))><span><strong>{{ $label }}</strong></span></label>
                        @endforeach
                    </div>
                    <div class="bm-form-row">
                        <div><label class="bm-label" for="attOther">অন্যান্য কাগজ <small>ঐচ্ছিক</small></label><input id="attOther" type="text" name="attachment_other" class="form-control" maxlength="120" value="{{ old('attachment_other') }}"></div>
                        <div><label class="bm-label" for="formDate">তারিখ</label><input id="formDate" type="date" name="form_date" class="form-control" value="{{ old('form_date', $today) }}" required></div>
                    </div>
                    <div><label class="bm-label" for="note">মন্তব্য <small>ফর্মে ছাপা হবে না · ঐচ্ছিক</small></label><input id="note" type="text" name="note" class="form-control" maxlength="255" value="{{ old('note') }}"></div>
                    <div class="bm-form-actions">
                        <button type="submit" class="bm-btn bm-btn-primary"><i class="fa-solid fa-print" aria-hidden="true"></i> সংরক্ষণ করে প্রিন্ট</button>
                        <a href="{{ route('serviceDesk') }}" class="bm-btn bm-btn-ghost">বাতিল</a>
                    </div>
                </div>
            </section>
        </div>
        <div class="bm-stack">
            <section class="bm-panel">
                <div class="bm-panel-head bm-c-student"><span class="bm-card-icon"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i></span><h2>গ্রাহকের আগের আবেদন</h2></div>
                <div class="bm-panel-body" id="histBox">
                    @forelse($history as $h)
                        <div class="d-flex justify-content-between gap-2 mb-2"><span>{{ BnFormat::dayMonth($h->form_date) }} · {{ implode(', ', $h->serviceLabels()) }}</span><b>{{ $h->statusLabel() }}</b></div>
                    @empty
                        <span class="bm-help">গ্রাহক বাছলে আগের আবেদন এখানে দেখা যাবে।</span>
                    @endforelse
                </div>
            </section>
            <section class="bm-panel">
                <div class="bm-panel-head bm-c-warn"><span class="bm-card-icon"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></span><h2>মনে রাখুন</h2></div>
                <div class="bm-panel-body"><ul class="bm-rules"><li>গ্রাহক বাছলেই নাম, নম্বর ও মোবাইল বসে যায়।</li><li>একাধিক সেবায় টিক দেওয়া যায়।</li><li>প্রিন্টের পর রেজিস্টারে অবস্থা বদলান: ব্যাংকে পাঠানো → সম্পন্ন।</li><li>গ্রাহকের স্বাক্ষর ও অফিসের যাচাইয়ের ঘর ফাঁকা ছাপা হবে।</li></ul></div>
            </section>
        </div>
    </div>
    </form>
</div>

<script>
(function () {
    var q = document.getElementById('custQ'), list = document.getElementById('custList'), help = document.getElementById('custHelp');
    var accId = document.getElementById('accId'), dpsSel = document.getElementById('dpsSel');
    var svcDps = document.getElementById('svcDps'), dpsBox = document.getElementById('dpsBox');
    var manual = document.getElementById('dpsManual'), textBox = document.getElementById('dpsTextBox'), dpsText = document.getElementById('dpsText');
    var timer = null, current = null, oldDps = @json(old('dps_account_id'));
    var url = @json(route('serviceDeskAccounts'));

    function toggleDps() {
        dpsBox.hidden = !svcDps.checked;
        textBox.hidden = !manual.checked;
        dpsSel.disabled = manual.checked;
        if (manual.checked) { dpsSel.value = ''; } else { dpsText.value = ''; }
    }
    function fillDps(items) {
        dpsSel.innerHTML = '<option value="">— ডিপিএস বেছে নিন —</option>';
        (items || []).forEach(function (d) {
            var o = document.createElement('option'); o.value = d.id; o.textContent = d.text; if (String(oldDps) === String(d.id)) { o.selected = true; } dpsSel.appendChild(o);
        });
        if (!items || !items.length) { dpsSel.options[0].textContent = '— এই গ্রাহকের চলমান ডিপিএস নেই —'; }
    }
    function pick(a) {
        current = a; accId.value = a.id;
        document.getElementById('cName').value = a.name; document.getElementById('cNo').value = a.numberText; document.getElementById('cMob').value = a.mobile;
        q.value = a.name + ' — ' + a.numberText; list.hidden = true; q.setAttribute('aria-expanded', 'false');
        help.textContent = 'গ্রাহক বাছা হয়েছে। অন্য গ্রাহক চাইলে আবার খুঁজুন।';
        fillDps(a.dps); oldDps = null;
    }
    function render(items) {
        list.innerHTML = '';
        if (!items.length) { var li = document.createElement('li'); li.style.padding = '10px 12px'; li.textContent = 'কাউকে পাওয়া যায়নি।'; list.appendChild(li); }
        items.forEach(function (a) {
            var li = document.createElement('li'), b = document.createElement('button'); b.type = 'button';
            b.textContent = a.name; var s = document.createElement('small'); s.textContent = a.numberText + ' · ' + a.mobile; b.appendChild(s);
            b.addEventListener('click', function () { pick(a); }); li.appendChild(b); list.appendChild(li);
        });
        list.hidden = false; q.setAttribute('aria-expanded', 'true');
    }
    q.addEventListener('input', function () {
        clearTimeout(timer);
        var v = q.value.trim();
        if (v.length < 2) { list.hidden = true; return; }
        timer = setTimeout(function () {
            fetch(url + '?q=' + encodeURIComponent(v), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then(function (r) { return r.json(); }).then(render).catch(function () { help.textContent = 'খোঁজা যায়নি, আবার চেষ্টা করুন।'; });
        }, 250);
    });
    document.addEventListener('click', function (e) { if (!list.contains(e.target) && e.target !== q) { list.hidden = true; } });
    q.addEventListener('keydown', function (e) { if (e.key === 'Escape') { list.hidden = true; } });
    svcDps.addEventListener('change', toggleDps); manual.addEventListener('change', toggleDps);
    @if($account)
    q.value = @json($account->acName . ' — ' . BnFormat::accountNo($account->acNumber));
    fetch(url + '?q=' + encodeURIComponent(@json((string) $account->acNumber)), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.json(); }).then(function (items) { var m = items.find(function (x) { return x.id === {{ (int) $account->id }}; }); if (m) { fillDps(m.dps); } });
    @endif
    toggleDps();
})();
</script>
@endsection
