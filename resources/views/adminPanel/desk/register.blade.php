@extends('adminPanel.include')
@section('calculasTitle') সেবা আবেদন ও রেমিট্যান্স রেজিস্টার @endsection
@section('calculasBody')
@php
    use App\Models\Remittance;
    use App\Models\ServiceRequest;
    use App\Support\BnFormat;
    $bn = fn ($v) => BnFormat::digits($v);
    $q = request('q');
    $st = request('status');
    $base = ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'q' => $q, 'status' => $st];
    $tone = ['printed' => 'student', 'paid' => 'finance', 'hold' => 'warn', 'cancelled' => 'danger', 'sent' => 'teacher', 'done' => 'finance'];
@endphp
<div class="bm-page bm-c-teacher">
    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid fa-clipboard-list" aria-hidden="true"></i></span>
        <div class="bm-head-copy"><h1>রেজিস্টার</h1><p>{{ BnFormat::date($from) }} থেকে {{ BnFormat::date($to) }} · সব রেমিট্যান্স ও সেবা আবেদন</p></div>
        <div class="bm-head-actions">
            @if($admin)<a class="bm-btn bm-btn-ghost bm-btn-sm" href="{{ route('serviceDeskCsv', array_merge($base, ['tab' => $tab])) }}"><i class="fa-solid fa-file-csv" aria-hidden="true"></i> CSV</a>@endif
            <a class="bm-btn bm-btn-ghost bm-btn-sm" href="{{ route('serviceDesk') }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> হাব</a>
        </div>
    </header>

    @if(session()->has('success'))<div class="alert alert-success mb-0"><i class="fa-solid fa-circle-check"></i> <span>{{ session('success') }}</span></div>@endif
    @if(session()->has('error'))<div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ session('error') }}</span></div>@endif

    <nav class="bm-chip-row" aria-label="ট্যাব">
        <a class="bm-pill-link {{ $tab === 'remit' ? 'is-on' : '' }}" href="{{ route('serviceDeskRegister', array_merge($base, ['tab' => 'remit', 'status' => null])) }}" @if($tab === 'remit') aria-current="page" @endif>রেমিট্যান্স ({{ $bn($counts['remit']) }})</a>
        <a class="bm-pill-link {{ $tab === 'service' ? 'is-on' : '' }}" href="{{ route('serviceDeskRegister', array_merge($base, ['tab' => 'service', 'status' => null])) }}" @if($tab === 'service') aria-current="page" @endif>সেবা আবেদন ({{ $bn($counts['service']) }})</a>
    </nav>

    <form method="GET" action="{{ route('serviceDeskRegister') }}" class="bm-audit-filter">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div><label class="bm-label" for="f1">শুরু</label><input id="f1" type="date" name="from" class="form-control" value="{{ $from->toDateString() }}"></div>
        <div><label class="bm-label" for="f2">শেষ</label><input id="f2" type="date" name="to" class="form-control" value="{{ $to->toDateString() }}"></div>
        <div><label class="bm-label" for="f3">অবস্থা</label>
            <select id="f3" name="status" class="form-select"><option value="">সব</option>
                @foreach(($tab === 'remit' ? Remittance::STATUSES : ServiceRequest::STATUSES) as $k => $l)<option value="{{ $k }}" @selected($st === $k)>{{ $l }}</option>@endforeach
            </select></div>
        <div><label class="bm-label" for="f4">খুঁজুন</label><input id="f4" type="search" name="q" class="form-control" value="{{ $q }}" placeholder="নাম / মোবাইল / নম্বর"></div>
        <div><button class="bm-btn bm-btn-primary" type="submit"><i class="fa-solid fa-filter" aria-hidden="true"></i> ছাঁকুন</button></div>
    </form>

    @if($tab === 'remit')
    <section class="bm-panel">
        <div class="bm-panel-head bm-c-system-ind"><span class="bm-card-icon"><i class="fa-solid fa-coins" aria-hidden="true"></i></span><h2>রেমিট্যান্স</h2></div>
        <div class="bm-panel-body">
            @if($remits->isEmpty())
                <div class="bm-empty-state"><i class="fa-solid fa-coins" aria-hidden="true"></i> এই সময়ে কোনো রেমিট্যান্স নেই।</div>
            @else
            <div class="bm-table-wrap"><table class="bm-table">
                <thead><tr><th scope="col">তারিখ</th><th scope="col">প্রাপক</th><th scope="col">আইডি / রেফারেন্স</th><th scope="col">প্রেরক</th><th scope="col" class="text-end">টাকা</th><th scope="col">অবস্থা</th><th scope="col"><span class="visually-hidden">কাজ</span></th></tr></thead>
                <tbody>
                @foreach($remits as $r)
                    <tr>
                        <td class="text-nowrap">{{ BnFormat::dayMonth($r->form_date) }}</td>
                        <td><strong>{{ $r->receiver_name }}</strong><br><small class="bm-mono">{{ $r->receiver_mobile }}</small></td>
                        <td>@if($admin)<small>{{ $r->idTypeLabel() }}</small><br><span class="bm-mono">{{ $r->id_number }}</span>@if($r->reference_no)<br><small class="bm-mono">রেফ: {{ $r->reference_no }}</small>@endif @else <small class="bm-help">শুধু ম্যানেজার দেখেন</small> @endif</td>
                        <td>{{ $r->sender_name }}@if($r->sender_country)<br><small>{{ $r->sender_country }}</small>@endif</td>
                        <td class="text-end text-nowrap"><strong>{{ BnFormat::taka($r->amount) }}</strong></td>
                        <td><span class="bm-tag bm-c-{{ $tone[$r->status] ?? 'system' }}">{{ $r->statusLabel() }}</span></td>
                        <td><div class="bm-actions">
                            <a class="bm-icon-btn" href="{{ route('remittancePrint', $r->id) }}" title="আবার প্রিন্ট" aria-label="আবার প্রিন্ট: {{ $r->receiver_name }}"><i class="fa-solid fa-print" aria-hidden="true"></i></a>
                            @if($admin && $r->isOpen())
                                <form method="POST" action="{{ route('remittanceStatus', $r->id) }}">@csrf<input type="hidden" name="action" value="paid"><button class="bm-icon-btn" title="পরিশোধিত করুন" aria-label="পরিশোধিত করুন: {{ $r->receiver_name }}"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></button></form>
                                @if($r->status !== 'hold')<form method="POST" action="{{ route('remittanceStatus', $r->id) }}">@csrf<input type="hidden" name="action" value="hold"><button class="bm-icon-btn" title="হোল্ডে রাখুন" aria-label="হোল্ডে রাখুন: {{ $r->receiver_name }}"><i class="fa-solid fa-pause" aria-hidden="true"></i></button></form>@endif
                                <form method="POST" action="{{ route('remittanceStatus', $r->id) }}" onsubmit="return confirm('এটি বাতিল করবেন?')">@csrf<input type="hidden" name="action" value="cancel"><button class="bm-icon-btn" title="বাতিল" aria-label="বাতিল: {{ $r->receiver_name }}"><i class="fa-solid fa-ban" aria-hidden="true"></i></button></form>
                            @endif
                        </div></td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot><tr><th colspan="4" scope="row" class="text-end">মোট (বাতিল বাদে)</th><th class="text-end text-nowrap">{{ BnFormat::taka($remitSum) }}</th><td colspan="2"></td></tr></tfoot>
            </table></div>
            @endif
        </div>
    </section>
    @else
    <section class="bm-panel">
        <div class="bm-panel-head bm-c-teacher"><span class="bm-card-icon"><i class="fa-solid fa-file-lines" aria-hidden="true"></i></span><h2>সেবা আবেদন</h2></div>
        <div class="bm-panel-body">
            @if($services->isEmpty())
                <div class="bm-empty-state"><i class="fa-solid fa-file-lines" aria-hidden="true"></i> এই সময়ে কোনো সেবা আবেদন নেই।</div>
            @else
            <div class="bm-table-wrap"><table class="bm-table">
                <thead><tr><th scope="col">তারিখ</th><th scope="col">গ্রাহক</th><th scope="col">সেবা</th><th scope="col">অগ্রগতি</th><th scope="col"><span class="visually-hidden">কাজ</span></th></tr></thead>
                <tbody>
                @foreach($services as $s)
                    @php $steps = ['printed' => 'প্রিন্ট', 'sent' => 'পাঠানো', 'done' => 'সম্পন্ন']; $order = array_keys($steps); $idx = array_search($s->status, $order, true); @endphp
                    <tr>
                        <td class="text-nowrap">{{ BnFormat::dayMonth($s->form_date) }}</td>
                        <td><strong>{{ $s->customer_name }}</strong><br><small class="bm-mono">{{ BnFormat::accountNo($s->account_no) }} · {{ $s->mobile }}</small></td>
                        <td>{{ implode(', ', $s->serviceLabels()) }}@if($s->dps_text)<br><small>{{ $s->dps_text }}</small>@elseif($s->dps)<br><small>ডিপিএস {{ $s->dps->dps_number }}</small>@endif</td>
                        <td>@if($s->status === 'cancelled')<span class="bm-tag bm-c-danger">বাতিল</span>@else
                            <div class="bm-step-line">@foreach($steps as $k => $l)<span class="{{ $idx !== false && array_search($k, $order, true) <= $idx ? 'on' : 'off' }}">{{ array_search($k, $order, true) <= $idx ? '●' : '○' }} {{ $l }}</span>@if(!$loop->last)<span class="off">→</span>@endif @endforeach</div>@endif</td>
                        <td><div class="bm-actions">
                            <a class="bm-icon-btn" href="{{ route('serviceRequestPrint', $s->id) }}" title="আবার প্রিন্ট" aria-label="আবার প্রিন্ট: {{ $s->customer_name }}"><i class="fa-solid fa-print" aria-hidden="true"></i></a>
                            @if($admin && $s->isOpen())
                                <form method="POST" action="{{ route('serviceRequestStatus', $s->id) }}">@csrf<input type="hidden" name="action" value="next"><button class="bm-btn bm-btn-ghost bm-btn-sm">{{ $s->status === 'printed' ? 'ব্যাংকে পাঠানো হয়েছে' : 'সম্পন্ন' }}</button></form>
                                <form method="POST" action="{{ route('serviceRequestStatus', $s->id) }}" onsubmit="return confirm('এটি বাতিল করবেন?')">@csrf<input type="hidden" name="action" value="cancel"><button class="bm-icon-btn" title="বাতিল" aria-label="বাতিল: {{ $s->customer_name }}"><i class="fa-solid fa-ban" aria-hidden="true"></i></button></form>
                            @endif
                        </div></td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            @endif
        </div>
    </section>
    @endif
</div>
@endsection
