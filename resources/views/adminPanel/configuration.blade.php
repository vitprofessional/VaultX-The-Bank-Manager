@extends('adminPanel.include')
@section('calculasTitle') সেটিংস — আউটলেট, কার্ড, ফর্ম ও অফিস @endsection
@section('calculasBody')
@php
    use App\Support\BnFormat;
    $c = $config;
    $v = fn ($key, $fallback = '') => old($key, $c->{$fallback ?: $key} ?? '');
    $val = fn ($field, $column, $default = '') => old($field, filled($c->{$column} ?? null) ? $c->{$column} : $default);
    $offDays = array_filter(explode(',', (string) ($c->weekly_off ?? '')));
    $offDays = old('weeklyOff', $offDays);
    $days = ['sat' => 'শনি', 'sun' => 'রবি', 'mon' => 'সোম', 'tue' => 'মঙ্গল', 'wed' => 'বুধ', 'thu' => 'বৃহস্পতি', 'fri' => 'শুক্র'];
    $leaves = (int) $val('chequeDefaultLeaves', 'cheque_default_leaves', 20);
    $logos = [
        ['bankLogo', 'bank_logo', 'ব্যাংকের লোগো', 'saveBankLogo', 'delBankLogo'],
        ['secondLogo', 'logo_2', 'এজেন্ট ব্যাংকিং লোগো', 'saveSecondLogo', 'delSecondLogo'],
        ['thirdLogo', 'logo_3', 'তৃতীয় লোগো (রকেট)', 'saveThirdLogo', 'delThirdLogo'],
    ];
    $field = function ($name, $label, $value, $where = '', $hint = '', $type = 'text', $extra = '') {
        return compact('name', 'label', 'value', 'where', 'hint', 'type', 'extra');
    };
    $outletFields = [
        $field('businessName', 'আউটলেট / সাব-এজেন্টের নাম', $val('businessName', 'business_name'), 'ফর্ম · কার্ড'),
        $field('businessLocation', 'লোকেশন', $val('businessLocation', 'location'), 'চেক বই', 'যেমন Burichong Bazar, Cumilla'),
        $field('outletAccountNo', 'আউটলেটের অ্যাকাউন্ট নম্বর', $val('outletAccountNo', 'outlet_account_no'), 'চেক বই'),
        $field('sealText', 'সিলের লেখা', $val('sealText', 'seal_text'), 'সব ফর্ম', 'নিচে PROPRIETOR লেখা নিজে থেকে বসবে। খালি রাখলে আউটলেটের নাম যাবে।'),
        $field('contactNumber', 'আউটলেটের যোগাযোগ নম্বর', $val('contactNumber', 'contact_number'), 'দুই কার্ড'),
        $field('contactHours', 'যোগাযোগের সময়', $val('contactHours', 'contact_hours', '9.30AM–5.30PM'), 'দুই কার্ড'),
        $field('emailAddress', 'ইমেইল', $val('emailAddress', 'email'), '', '', 'email'),
        $field('licenseNo', 'লাইসেন্স নম্বর', $val('licenseNo', 'license_no')),
        $field('businessThana', 'থানা', $val('businessThana', 'thana')),
        $field('businessDistrict', 'জেলা', $val('businessDistrict', 'district')),
    ];
    $bankFields = [
        $field('bankName', 'ব্যাংকের নাম', $val('bankName', 'bank_name', 'Dutch-Bangla Bank PLC'), 'দুই কার্ড'),
        $field('linkedBranch', 'লিংকড ব্রাঞ্চ (ম্যানেজার ব্রাঞ্চ)', $val('linkedBranch', 'linked_branch'), 'এটিএম · কার্ড', 'জেলাসহ এটিএম ফর্মে আর দুই কার্ডে যায়'),
        $field('branchDistrict', 'ব্রাঞ্চের জেলা', $val('branchDistrict', 'branch_district'), 'এটিএম · কার্ড'),
        $field('routingNumber', 'রাউটিং নম্বর', $val('routingNumber', 'routing_number'), 'দুই কার্ড'),
        $field('bankSwift', 'SWIFT কোড', $val('bankSwift', 'swift_code'), 'দুই কার্ড'),
        $field('bankHelpline', 'হেল্পলাইন', $val('bankHelpline', 'helpline'), 'দুই কার্ড'),
    ];
    $idFields = [
        $field('cardTagline', 'ব্যাংকের নামের নিচের লাইন (ঐচ্ছিক)', $val('cardTagline', 'card_tagline'), 'আইডি কার্ড', 'যেমন Agent Banking · খালি রাখলে কার্ডে কিছু বসবে না'),
        $field('cardSignName', 'স্বাক্ষরকারীর নাম (ঐচ্ছিক)', $val('cardSignName', 'card_signatory_name'), 'আইডি কার্ড', 'সইয়ের নিচে ছাপা হবে'),
        $field('cardSignTitle', 'স্বাক্ষরকারীর পদ', $val('cardSignTitle', 'card_signatory_title', 'Proprietor'), 'আইডি কার্ড', 'যেমন Proprietor'),
    ];
    $formFields = [
        $field('atmReceivingBranch', 'এটিএম রিসিভিং ব্রাঞ্চ কোড (ডিফল্ট)', $val('atmReceivingBranch', 'atm_receiving_branch', 'I94'), 'এটিএম', 'শুধু কোড · ফর্ম পূরণের সময় বদলানো যাবে'),
        $field('chequeBaseBranch', 'চেক বইয়ের প্রসেসিং / বেস ব্রাঞ্চ', $val('chequeBaseBranch', 'cheque_base_branch', 'Burichong Sub'), 'চেক বই'),
        $field('chequeCollectionBranch', 'চেক বইয়ের কালেকশন ব্রাঞ্চ (ডিফল্ট)', $val('chequeCollectionBranch', 'cheque_collection_branch', 'Burichong Sub (I94)'), 'চেক বই'),
    ];
@endphp
<div class="bm-page bm-c-system">
    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid fa-sliders" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>সেটিংস — আউটলেট, কার্ড, ফর্ম ও অফিস</h1>
            <p>কার্ড আর ফর্মে যে তথ্য বারবার লাগে আর অফিসের সময়, একবার এখানে দিন। একবার বদলালে সব জায়গায় বদলাবে।</p>
        </div>
    </header>

    @if(session()->has('success'))
        <div class="alert alert-success mb-0"><i class="fa-solid fa-circle-check"></i> <span>{{ session()->get('success') }}</span></div>
    @endif
    @if(session()->has('error'))
        <div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ session()->get('error') }}</span></div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ $errors->first() }}</span></div>
    @endif

    <div class="bm-layout bm-layout-main">
        <div class="bm-stack">
            <form method="POST" action="{{ route('saveServerConfig') }}" class="bm-stack">
                @csrf
                <input type="hidden" name="businessId" value="{{ $c->id ?? '' }}">

                @foreach([['আউটলেটের তথ্য', 'fa-store', 'student', $outletFields], ['ব্যাংক ও ব্রাঞ্চ — অ্যাকাউন্ট ও ডিপিএস কার্ডে যায়', 'fa-building-columns', 'teacher', $bankFields], ['ফর্মের ডিফল্ট', 'fa-file-signature', 'finance', $formFields], ['কর্মীর আইডি কার্ডের লেখা — ব্যাংকের নাম ওপরের "ব্যাংকের নাম" থেকে আসে', 'fa-id-card', 'staff', $idFields]] as [$title, $icon, $pal, $fields])
                    <section class="bm-panel">
                        <div class="bm-panel-head bm-c-{{ $pal }}">
                            <span class="bm-card-icon"><i class="fa-solid {{ $icon }}" aria-hidden="true"></i></span>
                            <h2>{{ $title }}</h2>
                        </div>
                        <div class="bm-panel-body bm-form">
                            <div class="bm-settings-grid">
                                @foreach($fields as $fd)
                                    <div>
                                        <label class="bm-label" for="{{ $fd['name'] }}">{{ $fd['label'] }} @if($fd['where'])<small>{{ $fd['where'] }}</small>@endif</label>
                                        <input type="{{ $fd['type'] }}" class="form-control form-control-lg" id="{{ $fd['name'] }}" name="{{ $fd['name'] }}" value="{{ $fd['value'] }}" maxlength="255" autocomplete="off">
                                        @if($fd['hint'])<p class="bm-help">{{ $fd['hint'] }}</p>@endif
                                    </div>
                                @endforeach
                            </div>
                            @if($pal === 'finance')
                                <div>
                                    <label class="bm-label" for="chequeDefaultLeaves">চেক বইয়ের ডিফল্ট পাতা <small>চেক বই</small></label>
                                    <div class="bm-preset-row bm-c-finance">
                                        <input type="number" class="form-control form-control-lg bm-mono bm-preset-input" id="chequeDefaultLeaves" name="chequeDefaultLeaves" value="{{ $leaves }}" min="1" max="500">
                                        @foreach([20, 50, 100] as $n)
                                            <button type="button" class="bm-preset {{ $leaves === $n ? 'is-active' : '' }}" onclick="var i=document.getElementById('chequeDefaultLeaves');i.value={{ $n }};this.parentNode.querySelectorAll('.bm-preset').forEach(function(b){b.classList.remove('is-active')});this.classList.add('is-active')">{{ BnFormat::digits($n) }} পাতা</button>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    </section>
                @endforeach

                <section class="bm-panel">
                    <div class="bm-panel-head bm-c-attendance">
                        <span class="bm-card-icon"><i class="fa-solid fa-clock" aria-hidden="true"></i></span>
                        <h2>অফিস সময়</h2>
                    </div>
                    <div class="bm-panel-body bm-form">
                        <div class="bm-settings-grid">
                            <div>
                                <label class="bm-label" for="officeStart">অফিস শুরু</label>
                                <input type="time" class="form-control form-control-lg" id="officeStart" name="officeStart" value="{{ $val('officeStart', 'office_start', '09:30') }}">
                            </div>
                            <div>
                                <label class="bm-label" for="lateAfterMinutes">কত মিনিট পর "দেরি"</label>
                                <input type="number" class="form-control form-control-lg" id="lateAfterMinutes" name="lateAfterMinutes" value="{{ $val('lateAfterMinutes', 'late_after_minutes', 15) }}" min="0" max="240">
                                <p class="bm-help">যেমন ১৫ দিলে অফিস শুরুর ১৫ মিনিট পরে এলে দেরি</p>
                            </div>
                            <div>
                                <label class="bm-label" for="officeEnd">অফিস শেষ</label>
                                <input type="time" class="form-control form-control-lg" id="officeEnd" name="officeEnd" value="{{ $val('officeEnd', 'office_end', '18:00') }}">
                            </div>
                        </div>
                        <fieldset class="bm-choice-group">
                            <legend class="bm-label">সাপ্তাহিক ছুটি <small>যেদিন আউটলেট বন্ধ, বাছাই করুন</small></legend>
                            <div class="bm-day-chips">
                                @foreach($days as $key => $label)
                                    <span class="bm-day-chip">
                                        <input type="checkbox" id="off-{{ $key }}" name="weeklyOff[]" value="{{ $key }}" @checked(in_array($key, (array) $offDays, true))>
                                        <label for="off-{{ $key }}">{{ $label }}</label>
                                    </span>
                                @endforeach
                            </div>
                        </fieldset>
                        <p class="bm-help mb-0">অফিস সময় দিয়ে কর্মীর হাজিরায় "দেরি" নিজে থেকে ধরা হবে (কর্মী ও বেতনের নতুন অংশ চালু হলে)।</p>
                    </div>
                </section>

                <div><button type="submit" class="bm-btn bm-btn-primary"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> সেটিংস সংরক্ষণ</button></div>
            </form>

            <section class="bm-panel">
                <div class="bm-panel-head bm-c-result">
                    <span class="bm-card-icon"><i class="fa-solid fa-image" aria-hidden="true"></i></span>
                    <h2>লোগো — দুই কার্ডে যায়</h2>
                </div>
                <div class="bm-panel-body">
                    <div class="bm-logo-grid">
                        @foreach($logos as [$fieldName, $column, $label, $saveRoute, $delRoute])
                            <div class="bm-logo-card">
                                <strong>{{ $label }}</strong>
                                @if(!empty($c->{$column} ?? null))
                                    <img src="{{ asset('/public/upload/logos/' . $c->{$column}) }}" alt="{{ $label }}">
                                    <a data-method="post" href="{{ route($delRoute, ['id' => $c->id]) }}" onclick="return confirm('এই লোগোটি মুছবেন?')" class="bm-btn bm-btn-ghost bm-btn-sm bm-btn-danger-ghost"><i class="fa-solid fa-trash" aria-hidden="true"></i> মুছুন</a>
                                @else
                                    <form action="{{ route($saveRoute) }}" method="POST" enctype="multipart/form-data" class="bm-stack" style="gap:8px">
                                        @csrf
                                        <input type="hidden" name="businessId" value="{{ $c->id ?? '' }}">
                                        <label class="visually-hidden" for="{{ $fieldName }}">{{ $label }}</label>
                                        <input type="file" class="form-control" id="{{ $fieldName }}" name="{{ $fieldName }}" accept="image/png,image/jpeg,image/gif" required>
                                        <button class="bm-btn bm-btn-ghost bm-btn-sm" type="submit"><i class="fa-solid fa-upload" aria-hidden="true"></i> আপলোড</button>
                                    </form>
                                    <span class="bm-help mb-0">JPG, PNG বা GIF · সর্বোচ্চ ৩০০ KB</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        </div>

        <aside class="bm-panel">
            <div class="bm-panel-head bm-c-system">
                <span class="bm-card-icon"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></span>
                <h2>কোনটা কোথায় যায়</h2>
            </div>
            <div class="bm-panel-body">
                <ul class="bm-tips">
                    <li><i class="fa-solid fa-credit-card" aria-hidden="true"></i><span>এটিএম ফর্মে "Manager Branch" (লিংকড ব্রাঞ্চ ও জেলা) আর "Receiving Branch" কোড এখান থেকে যায়।</span></li>
                    <li><i class="fa-solid fa-id-card" aria-hidden="true"></i><span>অ্যাকাউন্ট কার্ড আর ডিপিএস কার্ডে ব্যাংকের নাম, ব্রাঞ্চ, রাউটিং, SWIFT, হেল্পলাইন, যোগাযোগ নম্বর, সময়, আউটলেটের নাম আর লোগো এখান থেকেই যায়।</span></li>
                    <li><i class="fa-solid fa-money-check" aria-hidden="true"></i><span>চেক বইয়ের ফর্মে আউটলেটের নাম, লোকেশন, আউটলেটের অ্যাকাউন্ট নম্বর আর দুই ব্রাঞ্চ এখান থেকে যায়।</span></li>
                    <li><i class="fa-solid fa-bell" aria-hidden="true"></i><span>ডরমেন্টের চিঠিতে আউটলেটের নাম আর সিলের লেখা এখান থেকে যায়।</span></li>
                    <li><i class="fa-solid fa-clock" aria-hidden="true"></i><span>অফিস সময় দিয়ে কর্মীর হাজিরায় "দেরি" নিজে থেকে ধরা হবে।</span></li>
                </ul>
            </div>
        </aside>
    </div>
</div>
@endsection
