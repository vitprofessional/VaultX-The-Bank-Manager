@extends('adminPanel.include')
@push('styles')
@include('adminPanel.partials.card-styles')
@endpush

@section('calculasTitle') অ্যাকাউন্ট কার্ড @endsection
@section('calculasBody')
@if(isset($data))
@php
    $typeBn = ['Savings' => 'সঞ্চয়ী হিসাব', 'Current' => 'চলতি হিসাব', 'School Banking' => 'স্কুল ব্যাংকিং', 'Interest Fee' => 'সুদমুক্ত হিসাব', 'Salary' => 'বেতন হিসাব'];
    $fingerBn = ['1' => 'বৃদ্ধাঙ্গুল', '2' => 'তর্জনী', '3' => 'মধ্যমা', '4' => 'অনামিকা', '5' => 'কনিষ্ঠা'];
    $fingerText = $data->acFinger ? ((str_starts_with($data->acFinger, 'L') ? 'বাম হাতের ' : 'ডান হাতের ') . ($fingerBn[substr($data->acFinger, 1)] ?? '') . ' (' . $data->acFinger . ')') : 'দেওয়া হয়নি';
    $opener = \App\Models\BankEmployee::find($data->employee_id);
    $canEditAc = Session::has('superAdmin') || (int) $data->employee_id === (int) $employee_id;
@endphp
<div class="bm-page bm-c-teacher">
    <header class="bm-page-head noprint">
        <span class="bm-head-icon"><i class="fa-solid fa-id-card" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>অ্যাকাউন্ট কার্ড</h1>
            <p>{{ $data->acName }} — <span class="bm-mono">{{ \App\Support\BnFormat::accountNo($data->acNumber) }}</span></p>
        </div>
        <div class="bm-head-actions">
            <button type="button" class="bm-btn bm-btn-primary bm-btn-sm" onclick="window.print()"><i class="fa-solid fa-print" aria-hidden="true"></i> কার্ড প্রিন্ট</button>
            <a href="{{ route('accountForms', ['id' => $data->id]) }}" class="bm-btn bm-btn-ghost bm-btn-sm"><i class="fa-solid fa-file-signature" aria-hidden="true"></i> ফর্ম ও আবেদন</a>
            @if($canEditAc)
                <a href="{{ route('acEdit', ['id' => $data->id]) }}" class="bm-btn bm-btn-ghost bm-btn-sm"><i class="fa-solid fa-pen" aria-hidden="true"></i> পরিবর্তন</a>
            @endif
            <a href="{{ route('accountCreation') }}" class="bm-btn bm-btn-ghost bm-btn-sm"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> নতুন</a>
            <a href="{{ route('acList') }}" class="bm-btn bm-btn-ghost bm-btn-sm"><i class="fa-solid fa-address-book" aria-hidden="true"></i> তালিকা</a>
        </div>
    </header>

    @if(session()->has('success'))
        <div class="alert alert-success mb-0 noprint"><i class="fa-solid fa-circle-check"></i> <span>{{ session()->get('success') }}</span></div>
    @endif

    <div class="bm-layout bm-layout-main bm-ac-layout">
        <section class="bm-panel bm-ac-card-panel">
            <div class="bm-panel-head bm-c-teacher">
                <span class="bm-card-icon"><i class="fa-solid fa-eye" aria-hidden="true"></i></span>
                <h2>প্রিন্টের প্রিভিউ</h2>
                <span class="bm-chip">৮৯ মিমি কার্ড</span>
            </div>
            <div class="bm-panel-body">
                <div class="bm-ac-stage">
                <div id="printArea">
                        <div class="account-print-wrap account">
                            @php
                                $cfg = (!empty($serverData) && $serverData->count() > 0) ? $serverData : null;
                                $logoUrl = fn ($file, $fallback) => !empty($file) ? asset('/public/upload/logos/') . '/' . $file : asset('/public/img/') . '/' . $fallback;
                                $bankName      = $cfg->bank_name ?? null ?: 'Dutch-Bangla Bank PLC';
                                $linked_branch = $cfg->linked_branch ?? null ?: 'Jhawtala SME/Krishi';
                                $branchDist    = $cfg->branch_district ?? null ?: 'Cumilla';
                                $routingNo     = $cfg->routing_number ?? null ?: '090191161';
                                $swiftCode     = $cfg->swift_code ?? null ?: 'DBBLBDDH';
                                $helpline      = $cfg->helpline ?? null ?: '16216';
                                $contactNo     = $cfg->contact_number ?? null ?: '01836994770';
                                $outletName    = $cfg->business_name ?? null ?: 'Virtual IT Professional';
                                $bankLogo      = $logoUrl($cfg->bank_logo ?? null, 'bankLogo.png');
                                $agentLogo     = $logoUrl($cfg->logo_2 ?? null, 'abLogo.jpg');
                                $sideLogo      = $logoUrl($cfg->logo_3 ?? null, 'rocket.jpg');

                                $thumbLabels = ['1' => 'Thumb', '2' => 'Index', '3' => 'Middle', '4' => 'Ring', '5' => 'Pinky'];
                                $finger = strtoupper(trim((string) $data->acFinger));
                                $validFinger = (bool) preg_match('/^[LR][1-5]$/', $finger);
                                $fingerTitle = $validFinger ? (($finger[0] === 'L' ? 'Left ' : 'Right ') . $thumbLabels[$finger[1]] . ' (' . $finger . ')') : '';
                            @endphp
                            <div class="ac-card">
                                <div class="ac-top">
                                    <img class="ac-side-logo" src="{{ $agentLogo }}" alt="Agent Banking">
                                    <div class="ac-brand"><img src="{{ $bankLogo }}" alt=""><b>{{ $bankName }}</b></div>
                                    <img class="ac-side-logo" src="{{ $sideLogo }}" alt="">
                                </div>
                                <div class="ac-rule"></div>
                                <div class="ac-meta"><b>Branch:</b> {{ $linked_branch }}, {{ $branchDist }} &nbsp;·&nbsp; <b>Routing:</b> {{ $routingNo }} &nbsp;·&nbsp; <b>SWIFT:</b> {{ $swiftCode }}</div>
                                <div class="ac-title">ACCOUNT DETAILS CARD</div>
                                <table class="ac-table">
                                    <colgroup><col style="width:19mm"><col style="width:23mm"><col style="width:12.5mm"><col></colgroup>
                                    <tr><th>A/C Name</th><td colspan="3" class="ac-big ac-bn">{{ $data->acName }}</td></tr>
                                    <tr><th>A/C Number</th><td colspan="3" class="ac-big ac-num">{{ \App\Support\BnFormat::accountNo($data->acNumber) }}</td></tr>
                                    <tr><th>Account Type</th><td>{{ $data->acType }}</td><th>Mobile</th><td class="ac-num" style="letter-spacing:.02em">{{ $data->acMobile }}</td></tr>
                                    <tr>
                                        <th>Thumb</th>
                                        <td>
                                            @if($validFinger)
                                                <span class="ac-fing" title="{{ $fingerTitle }}" aria-label="{{ $fingerTitle }}">
                                                    @foreach([5,4,3,2,1] as $n)<i class="{{ $finger === 'L'.$n ? 'on' : '' }}"></i>@endforeach
                                                    <span class="ac-sep"></span>
                                                    @foreach([1,2,3,4,5] as $n)<i class="{{ $finger === 'R'.$n ? 'on' : '' }}"></i>@endforeach
                                                    <b>{{ $finger }}</b>
                                                </span>
                                            @else
                                                <span class="ac-fing"><span class="ac-none">{{ $data->acFinger ?: '—' }}</span></span>
                                            @endif
                                        </td>
                                        <th>Outlet</th><td>{{ $outletName }}</td>
                                    </tr>
                                </table>
                                <div class="ac-foot"><span><b>Branch:</b> {{ $contactNo }} ({{ $cfg->contact_hours ?? null ?: '9.30AM–5.30PM' }})</span> &nbsp;·&nbsp; <span><b>Helpline:</b> {{ $helpline }} (24/7)</span></div>
                            </div>
                        </div>
                </div>
                </div>
            </div>
            <div class="bm-panel-foot">
                <span class="bm-help mb-0"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> প্রিন্টে শুধু এই কার্ডটি আসবে। প্রিন্ট সেটিংয়ে "Margins: None" আর "Background graphics" চালু রাখুন।</span>
            </div>
        </section>

        <aside class="bm-panel">
            <div class="bm-panel-head bm-c-student">
                <span class="bm-card-icon"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></span>
                <h2>অ্যাকাউন্টের তথ্য</h2>
            </div>
            <div class="bm-panel-body">
                <dl class="bm-dl">
                    <dt>হিসাবধারী</dt><dd>{{ $data->acName }}</dd>
                    <dt>অ্যাকাউন্ট নম্বর</dt><dd class="bm-mono">{{ \App\Support\BnFormat::accountNo($data->acNumber) }}</dd>
                    <dt>হিসাবের ধরন</dt><dd>{{ $typeBn[$data->acType] ?? ($data->acType ?: '—') }}</dd>
                    <dt>মোবাইল</dt><dd>@if($data->acMobile)<a class="bm-mono bm-tel" href="tel:{{ $data->acMobile }}">{{ $data->acMobile }}</a>@else — @endif</dd>
                    <dt>আঙুলের ছাপ</dt><dd>{{ $fingerText }}</dd>
                    <dt>আউটলেট</dt><dd>{{ $outletName }}</dd>
                    <dt>খুলেছেন</dt><dd>{{ $opener->name ?? '—' }}</dd>
                    <dt>খোলার তারিখ</dt><dd>{{ $data->created_at ? \App\Support\BnFormat::date($data->created_at) : '—' }}</dd>
                </dl>
            </div>
        </aside>
    </div>
</div>
@else
<div class="bm-page">
    <div class="bm-panel"><div class="bm-empty-state"><i class="fa-solid fa-id-card" aria-hidden="true"></i> অ্যাকাউন্টটি পাওয়া যায়নি। <div class="mt-3"><a class="bm-btn bm-btn-ghost bm-btn-sm" href="{{ route('acList') }}">তালিকায় ফিরুন</a></div></div></div>
</div>
@endif
@endsection
