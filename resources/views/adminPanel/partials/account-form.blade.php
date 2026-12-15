{{--
    নতুন অ্যাকাউন্ট ও অ্যাকাউন্ট এডিট — দুই পেজেই একই ফর্ম।
    $account থাকলে এডিট মোড।
--}}
@php
    $account = $account ?? null;
    $isEdit = (bool) $account;
    $types = [
        'Savings' => ['সঞ্চয়ী হিসাব', 'Savings', 'fa-piggy-bank', 'finance'],
        'Current' => ['চলতি হিসাব', 'Current', 'fa-briefcase', 'student'],
        'School Banking' => ['স্কুল ব্যাংকিং', 'School Banking', 'fa-graduation-cap', 'academic'],
        'Interest Fee' => ['সুদমুক্ত হিসাব', 'Interest Free', 'fa-hand-holding-heart', 'teacher'],
        'Salary' => ['বেতন হিসাব', 'Salary', 'fa-money-check-dollar', 'staff'],
    ];
    $fingers = ['1' => 'বৃদ্ধাঙ্গুল', '2' => 'তর্জনী', '3' => 'মধ্যমা', '4' => 'অনামিকা', '5' => 'কনিষ্ঠা'];
    $selType = old('acType', $account->acType ?? '');
    $selFinger = old('acFinger', $account->acFinger ?? '');
@endphp

<form class="bm-panel-body bm-form" method="POST" action="{{ $isEdit ? route('acUpdate') : route('saveAccount') }}">
    @csrf
    @if($isEdit)
        <input type="hidden" name="acId" value="{{ $account->id }}">
    @endif

    <div>
        <label class="bm-label" for="acName">হিসাবধারীর নাম <small>Account Holder Name</small></label>
        <input type="text" class="form-control form-control-lg" id="acName" name="acName" value="{{ old('acName', $account->acName ?? '') }}" placeholder="পূর্ণ নাম (NID অনুযায়ী)" maxlength="255" autocomplete="off" required @unless($isEdit) autofocus @endunless>
    </div>

    <div class="bm-form-row">
        <div>
            <label class="bm-label" for="acNo">অ্যাকাউন্ট নম্বর <small data-ac-count>{{ \App\Support\BnFormat::digits(strlen((string) old('acNo', $account->acNumber ?? ''))) }} / ১৩ সংখ্যা</small></label>
            <input type="text" class="form-control form-control-lg bm-mono" id="acNo" name="acNo" value="{{ old('acNo', $account->acNumber ?? '') }}" placeholder="যেমন: 1234567890123" inputmode="numeric" pattern="[0-9]{6,30}" maxlength="30" autocomplete="off" required>
        </div>
        <div>
            <label class="bm-label" for="acMobile">মোবাইল নম্বর <small>Mobile</small></label>
            <input type="tel" class="form-control form-control-lg bm-mono" id="acMobile" name="acMobile" value="{{ old('acMobile', $account->acMobile ?? '') }}" placeholder="01XXXXXXXXX" inputmode="tel" maxlength="20" autocomplete="off" required>
        </div>
    </div>

    <fieldset class="bm-choice-group">
        <legend class="bm-label">হিসাবের ধরন <small>Account Type</small></legend>
        <div class="bm-choice-grid">
            @foreach($types as $value => [$bnLabel, $enLabel, $icon, $palette])
                <div class="bm-choice bm-c-{{ $palette }}">
                    <input type="radio" name="acType" id="type-{{ \Illuminate\Support\Str::slug($value) }}" value="{{ $value }}" @checked($selType === $value) required>
                    <label for="type-{{ \Illuminate\Support\Str::slug($value) }}">
                        <span class="bm-choice-icon"><i class="fa-solid {{ $icon }}" aria-hidden="true"></i></span>
                        <span><strong>{{ $bnLabel }}</strong><small>{{ $enLabel }}</small></span>
                    </label>
                </div>
            @endforeach
            @if($selType !== '' && !array_key_exists($selType, $types))
                {{-- পুরনো ডাটায় অন্য কোনো ধরন থাকলে সেটাও রাখা --}}
                <div class="bm-choice bm-c-system">
                    <input type="radio" name="acType" id="type-other" value="{{ $selType }}" checked>
                    <label for="type-other"><span class="bm-choice-icon"><i class="fa-solid fa-circle-question" aria-hidden="true"></i></span><span><strong>{{ $selType }}</strong><small>আগের ধরন</small></span></label>
                </div>
            @endif
        </div>
    </fieldset>

    <fieldset class="bm-choice-group">
        <legend class="bm-label">যে আঙুলের ছাপ নেওয়া হয়েছে <small>Fingerprint</small></legend>
        <div class="bm-hands">
            @foreach(['L' => 'বাম হাত', 'R' => 'ডান হাত'] as $hand => $handLabel)
                <div class="bm-hand">
                    <span class="bm-hand-title"><i class="fa-regular fa-hand" aria-hidden="true" @if($hand === 'L') style="transform: scaleX(-1)" @endif></i> {{ $handLabel }}</span>
                    <div class="bm-fingers">
                        @foreach($fingers as $n => $fingerLabel)
                            @php $code = $hand . $n; @endphp
                            <div class="bm-finger">
                                <input type="radio" name="acFinger" id="finger-{{ $code }}" value="{{ $code }}" @checked($selFinger === $code)>
                                <label for="finger-{{ $code }}"><strong>{{ $code }}</strong><small>{{ $fingerLabel }}</small></label>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
        <p class="bm-help">ছাপ না নেওয়া থাকলে কিছু বাছাই না করলেও চলবে।</p>
    </fieldset>

    <fieldset class="bm-choice-group">
        <legend class="bm-label">অ্যাকাউন্টটি কি আগে থেকেই খোলা? <small>Existing account</small></legend>
        @php $isLegacy = (bool) old('is_legacy', $account->is_legacy ?? false); @endphp
        <label class="bm-check bm-c-teacher" style="max-width:640px"><input type="checkbox" name="is_legacy" id="isLegacy" value="1" @checked($isLegacy)><span><strong>হ্যাঁ, পুরনো অ্যাকাউন্ট — শুধু সিস্টেমে তুলছি</strong><small>"আজ/এই মাসে নতুন অ্যাকাউন্ট" গণনায় ধরা হবে না</small></span></label>
        <div id="legacyDateBox" class="mt-2" style="max-width:320px" @unless($isLegacy) hidden @endunless>
            <label class="bm-label" for="openedOn">আসল খোলার তারিখ <small>জানা থাকলে · ঐচ্ছিক</small></label>
            <input type="date" class="form-control" id="openedOn" name="opened_on" max="{{ now()->toDateString() }}" value="{{ old('opened_on', optional($account->opened_on ?? null)->toDateString()) }}">
        </div>
    </fieldset>

    <div class="d-flex flex-wrap gap-2">
        <button type="submit" class="bm-btn bm-btn-primary">
            <i class="fa-solid {{ $isEdit ? 'fa-floppy-disk' : 'fa-user-plus' }}" aria-hidden="true"></i>
            {{ $isEdit ? 'পরিবর্তন সংরক্ষণ' : 'অ্যাকাউন্ট তৈরি করুন' }}
        </button>
        <a href="{{ $isEdit ? route('acView', ['id' => $account->id]) : route('acList') }}" class="bm-btn bm-btn-ghost">বাতিল</a>
    </div>
</form>

@push('scripts')
<script>
    // অ্যাকাউন্ট নম্বরে শুধু সংখ্যা, আর কয় ঘর হলো তা দেখানো
    (function () {
        var input = document.getElementById('acNo');
        var counter = document.querySelector('[data-ac-count]');
        if (!input || !counter) { return; }
        var bn = '০১২৩৪৫৬৭৮৯';
        function toBn(n) { return String(n).replace(/[0-9]/g, function (d) { return bn[d]; }); }
        function update() {
            var clean = input.value.replace(/[^0-9]/g, '');
            if (clean !== input.value) { input.value = clean; }
            counter.textContent = toBn(clean.length) + ' / ১৩ সংখ্যা';
            counter.style.color = clean.length === 13 ? '#15803D' : '';
        }
        input.addEventListener('input', update);
        update();
    })();
    (function () {
        var c = document.getElementById('isLegacy'), box = document.getElementById('legacyDateBox');
        if (c && box) { c.addEventListener('change', function () { box.hidden = !c.checked; }); }
    })();
</script>
@endpush
