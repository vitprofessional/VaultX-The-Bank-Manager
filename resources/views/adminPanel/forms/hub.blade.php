@extends('adminPanel.include')
@section('calculasTitle') ফর্ম ও আবেদন — {{ $account->acName }} @endsection
@section('calculasBody')
@php
    use App\Support\BnFormat;
    use App\Models\AccountForm;
    $descs = [
        'atm_new' => 'নতুন ডেবিট কার্ডের আবেদন। কার্ডে ছাপার নাম ঘরে ঘরে বসে যাবে।',
        'atm_replace' => 'হারানো বা নষ্ট কার্ডের বদলে নতুন। পুরোনো কার্ডের নম্বর আর কারণ লাগবে।',
        'cheque' => 'A4 পাতায় দুটো কপি, মাঝে কাটার দাগ। পাতার সংখ্যা আপনি বসাবেন।',
        'dormant' => 'দীর্ঘদিন লেনদেন না থাকায় বন্ধ হওয়া হিসাব চালুর চিঠি।',
    ];
@endphp
<div class="bm-page bm-c-student">
    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid fa-file-signature" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>ফর্ম ও আবেদন</h1>
            <p>এই গ্রাহকের তথ্য দিয়ে ব্যাংকের ফর্ম পূরণ করে প্রিন্ট করুন। প্রতিটা প্রিন্ট রেজিস্টারে উঠবে।</p>
        </div>
        <div class="bm-head-actions">
            <a href="{{ route('acList') }}" class="bm-btn bm-btn-ghost bm-btn-sm"><i class="fa-solid fa-address-book" aria-hidden="true"></i> অ্যাকাউন্ট তালিকা</a>
            <a href="{{ route('accountFormRegister') }}" class="bm-btn bm-btn-ghost bm-btn-sm"><i class="fa-solid fa-clipboard-list" aria-hidden="true"></i> ফর্ম রেজিস্টার</a>
        </div>
    </header>

    @if(session()->has('success'))
        <div class="alert alert-success mb-0"><i class="fa-solid fa-circle-check"></i> <span>{{ session()->get('success') }}</span></div>
    @endif

    <section class="bm-panel bm-customer-strip">
        <span class="bm-avatar bm-c-student" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($account->acName), 0, 1)) }}</span>
        <div class="bm-customer-name"><strong>{{ $account->acName }}</strong><small>{{ $account->acType }}</small></div>
        <dl class="bm-customer-meta">
            <div><dt>অ্যাকাউন্ট নম্বর</dt><dd class="bm-mono">{{ BnFormat::accountNo($account->acNumber) }}</dd></div>
            <div><dt>মোবাইল</dt><dd class="bm-mono">{{ $account->acMobile ?: '—' }}</dd></div>
            <div><dt>আঙুলের ছাপ</dt><dd>{{ $account->acFinger ?: '—' }}</dd></div>
        </dl>
        <a href="{{ route('acView', ['id' => $account->id]) }}" class="bm-btn bm-btn-ghost bm-btn-sm"><i class="fa-solid fa-id-card" aria-hidden="true"></i> অ্যাকাউন্ট কার্ড</a>
    </section>

    <div class="bm-form-tiles">
        @foreach(AccountForm::TYPES as $key => [$label, $en, $icon, $pal])
            @php $last = $lastByType[$key] ?? null; @endphp
            <a class="bm-form-tile bm-c-{{ $pal }}" href="{{ route('accountFormFill', ['id' => $account->id, 'type' => $key]) }}">
                <span class="bm-form-tile-head">
                    <span class="bm-form-tile-icon"><i class="fa-solid {{ $icon }}" aria-hidden="true"></i></span>
                    <span><strong>{{ $label }}</strong><small>{{ $en }}</small></span>
                </span>
                <span class="bm-form-tile-desc">{{ $descs[$key] }}</span>
                <span class="bm-form-tile-foot">
                    <span>{{ $last ? 'শেষ: ' . BnFormat::dayMonth($last->form_date) . ' · ' . $last->statusLabel() : 'এখনো দেওয়া হয়নি' }}</span>
                    <span class="bm-form-tile-go">পূরণ ও প্রিন্ট <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
                </span>
            </a>
        @endforeach
    </div>

    <section class="bm-panel">
        <div class="bm-panel-head bm-c-system">
            <span class="bm-card-icon"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i></span>
            <h2>এই গ্রাহকের ফর্মের ইতিহাস</h2>
        </div>
        <div class="bm-panel-body">
            @if($history->isEmpty())
                <div class="bm-empty-state"><i class="fa-solid fa-file-circle-plus" aria-hidden="true"></i> এই গ্রাহকের জন্য এখনো কোনো ফর্ম প্রিন্ট হয়নি।</div>
            @else
                @include('adminPanel.forms.partials.table', ['forms' => $history, 'showCustomer' => false])
            @endif
        </div>
    </section>
</div>
@endsection
