@extends('adminPanel.include')
@section('calculasTitle') {{ $staff ? 'কর্মীর তথ্য পরিবর্তন' : 'নতুন কর্মী' }} @endsection
@section('calculasBody')
@php
    use App\Support\BnFormat;
    $isEdit = (bool) $staff;
    $v = fn ($key, $fallback = '') => old($key, $fallback);
    $bn = fn ($x) => BnFormat::digits($x);
    $avatar = $isEdit && $staff->avatar_path && file_exists(public_path($staff->avatar_path)) ? asset('public/' . $staff->avatar_path) : null;
    $designations = ['ক্যাশ অফিসার', 'কাস্টমার সার্ভিস অফিসার', 'মাঠকর্মী', 'অফিস সহকারী'];
    $departments = ['ক্যাশ', 'অপারেশন', 'সাপোর্ট'];
    $state = $v('status', $staff->status ?? 'active');
@endphp

<div class="bm-page bm-c-staff">
    @include('adminPanel.hr._tabs')

    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid {{ $isEdit ? 'fa-user-pen' : 'fa-user-plus' }}" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>{{ $isEdit ? 'কর্মীর তথ্য পরিবর্তন' : 'নতুন কর্মী যোগ' }}</h1>
            <p>{{ $isEdit ? $staff->full_name . ' · ' . $staff->employee_code : 'নাম, বেতন আর লগইনের তথ্য দিন। কর্মী কোড নিজে থেকে তৈরি হয়েছে।' }}</p>
        </div>
        <div class="bm-head-actions">
            <a class="bm-btn bm-btn-ghost bm-btn-sm" href="{{ route('hrEmployeeIndex') }}"><i class="fa-solid fa-list" aria-hidden="true"></i> কর্মী তালিকা</a>
        </div>
    </header>

    @if(session()->has('success'))
        <div class="alert alert-success mb-0"><i class="fa-solid fa-circle-check"></i> <span>{{ session('success') }}</span></div>
    @endif
    @if(session()->has('error'))
        <div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ session('error') }}</span></div>
    @endif

    <div class="bm-layout bm-layout-main">
        <section class="bm-panel">
            <div class="bm-panel-head bm-c-staff">
                <span class="bm-card-icon"><i class="fa-solid fa-id-badge" aria-hidden="true"></i></span>
                <h2>কর্মীর প্রোফাইল</h2>
            </div>
            <form class="bm-panel-body bm-form" method="POST" action="{{ route('hrEmployeeSave') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="employee_profile_id" value="{{ $staff->id ?? '' }}">

                @if($errors->any())
                    <div class="alert alert-danger mb-0" role="alert"><i class="fa-solid fa-circle-exclamation"></i>
                        <span>@foreach($errors->all() as $e){{ $e }}@if(!$loop->last)<br>@endif @endforeach</span></div>
                @endif

                <h3 class="bm-form-step"><span>১</span> ছবি ও পরিচয়</h3>
                <div class="bm-photo-row">
                    <span class="bm-photo" aria-hidden="true">
                        @if($avatar)<img src="{{ $avatar }}" alt="" data-photo-img>@else<b data-photo-initial>{{ $isEdit ? mb_substr(trim($staff->full_name), 0, 1) : '+' }}</b><img src="" alt="" data-photo-img hidden>@endif
                    </span>
                    <div>
                        <label class="bm-btn bm-btn-ghost bm-btn-sm" for="avatar"><i class="fa-solid fa-upload" aria-hidden="true"></i> ছবি বাছাই করুন</label>
                        <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp" class="visually-hidden" data-photo-input>
                        <p class="bm-help mb-0">JPG, PNG বা WEBP · সর্বোচ্চ ২ MB · আইডি কার্ডে যাবে</p>
                    </div>
                </div>
                <div class="bm-form-row">
                    <div>
                        <label class="bm-label" for="full_name">পূর্ণ নাম</label>
                        <input type="text" class="form-control form-control-lg" id="full_name" name="full_name" value="{{ $v('full_name', $staff->full_name ?? '') }}" maxlength="255" required autocomplete="off" @unless($isEdit) autofocus @endunless>
                    </div>
                    <div>
                        <label class="bm-label" for="employee_code">কর্মী কোড <small>নিজে থেকে তৈরি</small></label>
                        <input type="text" class="form-control form-control-lg bm-mono" id="employee_code" name="employee_code" value="{{ $v('employee_code', $code) }}" readonly>
                    </div>
                </div>
                <fieldset class="bm-choice-group">
                    <legend class="bm-label">অবস্থা</legend>
                    <div class="bm-choice-grid bm-choice-grid-2">
                        <div class="bm-choice bm-c-finance"><input type="radio" name="status" id="st-a" value="active" @checked($state === 'active')><label for="st-a"><span class="bm-choice-icon"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></span><span><strong>সক্রিয়</strong><small>হাজিরা ও বেতনে আসবেন</small></span></label></div>
                        <div class="bm-choice bm-c-system"><input type="radio" name="status" id="st-i" value="inactive" @checked($state === 'inactive')><label for="st-i"><span class="bm-choice-icon"><i class="fa-solid fa-circle-pause" aria-hidden="true"></i></span><span><strong>নিষ্ক্রিয়</strong><small>চাকরি ছেড়েছেন বা বন্ধ</small></span></label></div>
                    </div>
                </fieldset>

                <h3 class="bm-form-step"><span>২</span> যোগাযোগ</h3>
                <div class="bm-form-row">
                    <div>
                        <label class="bm-label" for="mobile">মোবাইল</label>
                        <input type="tel" class="form-control form-control-lg bm-mono" id="mobile" name="mobile" value="{{ $v('mobile', $staff->mobile ?? '') }}" placeholder="01XXXXXXXXX" maxlength="30" autocomplete="off">
                    </div>
                    <div>
                        <label class="bm-label" for="email">ইমেইল <small>ঐচ্ছিক</small></label>
                        <input type="email" class="form-control form-control-lg" id="email" name="email" value="{{ $v('email', $staff->email ?? '') }}" maxlength="255" autocomplete="off">
                    </div>
                </div>

                <h3 class="bm-form-step"><span>৩</span> পদ ও বেতন</h3>
                <datalist id="desig">@foreach($designations as $d)<option value="{{ $d }}"></option>@endforeach</datalist>
                <datalist id="dept">@foreach($departments as $d)<option value="{{ $d }}"></option>@endforeach</datalist>
                <div class="bm-form-row">
                    <div>
                        <label class="bm-label" for="designation">পদ <small>তালিকা থেকে বা নতুন লিখুন</small></label>
                        <input type="text" class="form-control form-control-lg" id="designation" name="designation" value="{{ $v('designation', $staff->designation ?? '') }}" list="desig" maxlength="100" autocomplete="off">
                    </div>
                    <div>
                        <label class="bm-label" for="department">বিভাগ</label>
                        <input type="text" class="form-control form-control-lg" id="department" name="department" value="{{ $v('department', $staff->department ?? '') }}" list="dept" maxlength="100" autocomplete="off">
                    </div>
                    <div>
                        <label class="bm-label" for="joined_at">যোগদানের তারিখ</label>
                        <input type="date" class="form-control form-control-lg" id="joined_at" name="joined_at" value="{{ $v('joined_at', $staff && $staff->joined_at ? \Carbon\Carbon::parse($staff->joined_at)->format('Y-m-d') : '') }}">
                    </div>
                </div>
                <div class="bm-form-row">
                    <div>
                        <label class="bm-label" for="basic_salary">মূল বেতন (মাসিক)</label>
                        <input type="number" class="form-control form-control-lg bm-mono" id="basic_salary" name="basic_salary" value="{{ $v('basic_salary', $staff ? (float) $staff->basic_salary : '') }}" min="0" step="0.01" inputmode="decimal" required>
                    </div>
                    <div>
                        <label class="bm-label" for="monthly_allowance">নির্দিষ্ট মাসিক ভাতা <small>ঐচ্ছিক</small></label>
                        <input type="number" class="form-control form-control-lg bm-mono" id="monthly_allowance" name="monthly_allowance" value="{{ $v('monthly_allowance', $staff ? (float) $staff->monthly_allowance : '') }}" min="0" step="0.01" inputmode="decimal" placeholder="0">
                        <p class="bm-help">যাতায়াত বা মোবাইল ভাতা ইত্যাদি · প্রতি মাসের বেতনে নিজে থেকে বসবে।</p>
                    </div>
                </div>

                @if($isSuper)
                    <h3 class="bm-form-step"><span>৪</span> লগইন ও হাজিরার অনুমতি</h3>
                    <p class="bm-help mt-0"><span class="bm-tag bm-c-teacher">শুধু সুপার অ্যাডমিন</span> এই অংশ অন্য অ্যাডমিনরা দেখতে বা বদলাতে পারেন না।</p>
                    <div class="bm-form-row">
                        <label class="bm-toggle"><input type="checkbox" name="can_login" value="1" @checked($v('can_login', $staff->can_login ?? false))><span><strong>নিজের প্যানেলে লগইন</strong><small>কর্মী কোড আর পাসওয়ার্ড দিয়ে</small></span></label>
                        <label class="bm-toggle"><input type="checkbox" name="attendance_access" value="1" @checked($v('attendance_access', $staff->attendance_access ?? false))><span><strong>নিজে হাজিরা দেওয়া</strong><small>প্যানেল থেকে আসা-যাওয়ার সময় দেবেন</small></span></label>
                    </div>
                    <div>
                        <label class="bm-label" for="login_password">{{ $isEdit && $staff->login_password ? 'নতুন পাসওয়ার্ড' : 'পাসওয়ার্ড' }} <small>কমপক্ষে ৬ অক্ষর{{ $isEdit && $staff->login_password ? ' · খালি রাখলে আগেরটাই থাকবে' : '' }}</small></label>
                        <input type="password" class="form-control form-control-lg" id="login_password" name="login_password" minlength="6" maxlength="64" autocomplete="new-password" placeholder="{{ $isEdit && $staff->login_password ? 'বদলাতে চাইলে লিখুন' : 'পাসওয়ার্ড দিন' }}">
                    </div>
                @endif

                <div class="bm-panel-foot border-0 px-0 pb-0">
                    <button type="submit" class="bm-btn bm-btn-primary"><i class="fa-solid fa-check" aria-hidden="true"></i> {{ $isEdit ? 'পরিবর্তন সংরক্ষণ' : 'কর্মী যোগ করুন' }}</button>
                    <a href="{{ route('hrEmployeeIndex') }}" class="bm-btn bm-btn-ghost">বাতিল</a>
                </div>
            </form>
        </section>

        <aside class="bm-stack">
            @if($isEdit)
                <section class="bm-panel">
                    <div class="bm-panel-head bm-c-student"><span class="bm-card-icon"><i class="fa-solid fa-eye" aria-hidden="true"></i></span><h2>এক নজরে</h2></div>
                    <div class="bm-panel-body">
                        <dl class="bm-dl mb-0">
                            <dt>মোট মাসিক বেতন</dt><dd>{{ BnFormat::taka((float) $staff->basic_salary + (float) $staff->monthly_allowance) }}</dd>
                            <dt>এ মাসের হাজিরা</dt><dd>{{ $bn($monthAtt['present'] + $monthAtt['late']) }} দিন উপস্থিত@if($monthAtt['late']) · {{ $bn($monthAtt['late']) }} দিন দেরি @endif</dd>
                            <dt>শেষ বেতন</dt><dd>{{ $lastPaid ? BnFormat::monthYear(\Carbon\Carbon::createFromFormat('Y-m', $lastPaid->payroll_month)) . ' · পরিশোধিত' : 'এখনো দেওয়া হয়নি' }}</dd>
                        </dl>
                    </div>
                    <div class="bm-panel-foot">
                        <a class="bm-btn bm-btn-ghost bm-btn-sm" href="{{ route('hrEmployeeIdCardPreview', ['id' => $staff->id]) }}"><i class="fa-solid fa-id-card" aria-hidden="true"></i> আইডি কার্ড দেখুন</a>
                    </div>
                </section>

                @if($isSuper)
                    <section class="bm-panel">
                        <div class="bm-panel-head bm-c-teacher"><span class="bm-card-icon"><i class="fa-solid fa-desktop" aria-hidden="true"></i></span><h2>যুক্ত কম্পিউটার</h2></div>
                        <div class="bm-panel-body">
                            @if($staff->device_bound_at)
                                <p class="mb-2"><strong>একটি কম্পিউটার যুক্ত আছে</strong><br><small class="text-muted">{{ BnFormat::dayMonth($staff->device_bound_at) }} থেকে। এই অ্যাকাউন্টে শুধু ওই কম্পিউটার থেকে লগইন করা যায়।</small></p>
                                <form method="POST" action="{{ route('hrEmployeeDeviceReset', ['id' => $staff->id]) }}" onsubmit="return confirm('এই কর্মী অন্য কম্পিউটার থেকে লগইন করতে পারবেন। চালিয়ে যাবেন?')">
                                    @csrf
                                    <button type="submit" class="bm-btn bm-btn-ghost bm-btn-sm"><i class="fa-solid fa-rotate" aria-hidden="true"></i> কম্পিউটার বদলের অনুমতি দিন</button>
                                </form>
                            @else
                                <p class="mb-0 text-muted">এখনো কোনো কম্পিউটার যুক্ত হয়নি। কর্মী প্রথমবার লগইন করলে সেই কম্পিউটার যুক্ত হয়ে যাবে।</p>
                            @endif
                        </div>
                    </section>

                    <form method="POST" action="{{ route('hrEmployeeDelete', ['id' => $staff->id]) }}" onsubmit="return confirm('{{ $staff->full_name }}-কে মুছে ফেলবেন? এটা ফেরানো যাবে না।')">
                        @csrf
                        <button type="submit" class="bm-btn bm-btn-ghost bm-btn-danger-ghost bm-btn-block"><i class="fa-solid fa-trash" aria-hidden="true"></i> কর্মী মুছে ফেলুন</button>
                        <p class="bm-help text-center">বেতনের রেকর্ড থাকলে মোছা যাবে না — তখন "নিষ্ক্রিয়" করুন।</p>
                    </form>
                @endif
            @else
                <section class="bm-panel">
                    <div class="bm-panel-head bm-c-system"><span class="bm-card-icon"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></span><h2>জেনে রাখুন</h2></div>
                    <div class="bm-panel-body">
                        <ul class="bm-tips mb-0">
                            <li>মূল বেতন থেকেই হাজিরার কাটার হিসাব হয়।</li>
                            <li>নির্দিষ্ট ভাতা দিলে প্রতি মাসের বেতনে নিজে থেকে যোগ হবে।</li>
                            <li>ছবি দিলে আইডি কার্ডে বসবে।</li>
                            <li>লগইনের অনুমতি সুপার অ্যাডমিন দিতে পারেন।</li>
                        </ul>
                    </div>
                </section>
            @endif
        </aside>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var input = document.querySelector('[data-photo-input]');
    if (!input) return;
    input.addEventListener('change', function () {
        var f = input.files && input.files[0];
        if (!f) return;
        var img = document.querySelector('[data-photo-img]');
        var ini = document.querySelector('[data-photo-initial]');
        img.src = URL.createObjectURL(f); img.hidden = false;
        if (ini) ini.hidden = true;
    });
});
</script>
@endsection
