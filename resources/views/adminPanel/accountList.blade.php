@extends('adminPanel.include')
@section('calculasTitle') অ্যাকাউন্ট তালিকা @endsection
@section('calculasBody')
@php
    $bn = fn ($v) => \App\Support\BnFormat::digits($v);
    $accounts = \App\Models\AccountList::orderBy('id', 'desc')->get();
    $openers = \App\Models\BankEmployee::pluck('name', 'id');
    $typeLabels = [
        'Savings' => ['সঞ্চয়ী', 'finance'],
        'Current' => ['চলতি', 'student'],
        'School Banking' => ['স্কুল ব্যাংকিং', 'academic'],
        'Interest Fee' => ['সুদমুক্ত', 'teacher'],
        'Salary' => ['বেতন', 'staff'],
    ];
    // পুরনো (আগে খোলা, শুধু তোলা) অ্যাকাউন্ট নতুনের গণনায় ধরা হয় না
    $fresh = $accounts->where('is_legacy', false);
    $legacyCount = $accounts->count() - $fresh->count();
    $todayCount = $fresh->filter(fn ($a) => $a->created_at && $a->created_at->isToday())->count();
    $monthCount = $fresh->filter(fn ($a) => $a->created_at && $a->created_at->isSameMonth(now()))->count();
    $mineCount = $fresh->where('employee_id', $employee_id)->count();
    $isSuper = Session::has('superAdmin');
@endphp

<div class="bm-page bm-c-student">
    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid fa-address-book" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>অ্যাকাউন্ট তালিকা</h1>
            <p>আউটলেট থেকে খোলা সব কাস্টমার অ্যাকাউন্ট। নাম, নম্বর বা মোবাইল দিয়ে খুঁজুন।</p>
        </div>
        <div class="bm-head-actions">
            <a class="bm-btn bm-btn-primary bm-btn-sm" href="{{ route('accountCreation') }}"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> নতুন অ্যাকাউন্ট</a>
        </div>
    </header>

    @if(session()->has('success'))
        <div class="alert alert-success mb-0"><i class="fa-solid fa-circle-check"></i> <span>{{ session()->get('success') }}</span></div>
    @endif
    @if(session()->has('error'))
        <div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ session()->get('error') }}</span></div>
    @endif

    <div class="bm-kpis">
        <div class="bm-kpi bm-c-student">
            <span class="bm-kpi-icon"><i class="fa-solid fa-users" aria-hidden="true"></i></span>
            <div class="bm-kpi-body"><span class="bm-kpi-label">মোট অ্যাকাউন্ট</span><span class="bm-kpi-value">{{ $bn(number_format($accounts->count())) }}</span><span class="bm-kpi-hint">সব সময়ের@if($legacyCount) · পুরনো {{ $bn($legacyCount) }}টি@endif</span></div>
        </div>
        <div class="bm-kpi bm-c-teacher">
            <span class="bm-kpi-icon"><i class="fa-solid fa-calendar-day" aria-hidden="true"></i></span>
            <div class="bm-kpi-body"><span class="bm-kpi-label">আজ খোলা হয়েছে</span><span class="bm-kpi-value">{{ $bn($todayCount) }}</span><span class="bm-kpi-hint">{{ \App\Support\BnFormat::date() }}</span></div>
        </div>
        <div class="bm-kpi bm-c-finance">
            <span class="bm-kpi-icon"><i class="fa-solid fa-calendar" aria-hidden="true"></i></span>
            <div class="bm-kpi-body"><span class="bm-kpi-label">এই মাসে</span><span class="bm-kpi-value">{{ $bn($monthCount) }}</span><span class="bm-kpi-hint">নতুন অ্যাকাউন্ট</span></div>
        </div>
        <div class="bm-kpi bm-c-academic">
            <span class="bm-kpi-icon"><i class="fa-solid fa-user-check" aria-hidden="true"></i></span>
            <div class="bm-kpi-body"><span class="bm-kpi-label">আমার খোলা</span><span class="bm-kpi-value">{{ $bn($mineCount) }}</span><span class="bm-kpi-hint">আপনি যেগুলো খুলেছেন</span></div>
        </div>
    </div>

    <section class="bm-panel">
        <div class="bm-panel-head bm-c-student">
            <span class="bm-card-icon"><i class="fa-solid fa-list" aria-hidden="true"></i></span>
            <h2>সব অ্যাকাউন্ট</h2>
            @if($accounts->isNotEmpty())
                <div class="bm-type-filter" role="group" aria-label="ধরন অনুযায়ী দেখুন">
                    <button type="button" class="is-active" data-type-filter="">সব</button>
                    @foreach($typeLabels as $value => [$label, $palette])
                        @if($accounts->where('acType', $value)->count() > 0)
                            <button type="button" data-type-filter="{{ $label }}">{{ $label }} <span>{{ $bn($accounts->where('acType', $value)->count()) }}</span></button>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
        <div class="bm-panel-body">
            @if($accounts->isEmpty())
                <div class="bm-empty-state">
                    <i class="fa-solid fa-address-book" aria-hidden="true"></i>
                    এখনো কোনো অ্যাকাউন্ট খোলা হয়নি।
                    <div class="mt-3"><a class="bm-btn bm-btn-primary bm-btn-sm" href="{{ route('accountCreation') }}"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> প্রথম অ্যাকাউন্ট খুলুন</a></div>
                </div>
            @else
                <div class="bm-table-wrap">
                    <table id="accountListTable" class="bm-table datatable" data-order='[[4, "desc"]]'>
                        <thead>
                            <tr>
                                <th scope="col">হিসাবধারী</th>
                                <th scope="col">অ্যাকাউন্ট নম্বর</th>
                                <th scope="col">ধরন</th>
                                <th scope="col">মোবাইল</th>
                                <th scope="col">খোলা হয়েছে</th>
                                <th scope="col" class="bm-actions"><span class="visually-hidden">কাজ</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($accounts as $d)
                                @php
                                    [$typeLabel, $typePalette] = $typeLabels[$d->acType] ?? [$d->acType ?: '—', 'system'];
                                    $canEdit = $isSuper || (int) $d->employee_id === (int) $employee_id;
                                @endphp
                                <tr>
                                    <td>
                                        <div class="bm-person">
                                            <span class="bm-avatar bm-c-{{ $typePalette }}" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($d->acName), 0, 1)) }}</span>
                                            <span><strong>{{ $d->acName }}</strong>@if($d->acFinger)<small><i class="fa-solid fa-fingerprint" aria-hidden="true"></i> {{ $d->acFinger }}</small>@endif</span>
                                        </div>
                                    </td>
                                    <td><span class="bm-mono">{{ $d->acNumber }}</span></td>
                                    <td><span class="bm-tag bm-c-{{ $typePalette }}">{{ $typeLabel }}</span></td>
                                    <td>@if($d->acMobile)<a class="bm-mono bm-tel" href="tel:{{ $d->acMobile }}">{{ $d->acMobile }}</a>@else — @endif</td>
                                    <td data-order="{{ $d->created_at?->timestamp ?? 0 }}">
                                        @if($d->is_legacy)
                                            <span class="bm-tag bm-c-system">পুরনো অ্যাকাউন্ট</span>
                                            <small class="d-block text-muted">{{ $d->opened_on ? 'খোলা: ' . $d->opened_on->format('d M Y') : 'তোলা: ' . ($d->created_at ? $d->created_at->format('d M Y') : '—') }}</small>
                                        @else
                                            <span class="bm-time">{{ $d->created_at ? $d->created_at->format('d M Y') : '—' }}</span>
                                        @endif
                                        <small class="d-block text-muted">{{ $openers[$d->employee_id] ?? '' }}</small>
                                    </td>
                                    <td class="bm-actions">
                                        <a href="{{ route('acView', ['id' => $d->id]) }}" class="bm-icon-btn" aria-label="{{ $d->acName }} — কার্ড দেখুন ও প্রিন্ট" title="কার্ড দেখুন ও প্রিন্ট"><i class="fa-solid fa-print" aria-hidden="true"></i></a>
                                        <a href="{{ route('accountForms', ['id' => $d->id]) }}" class="bm-icon-btn" aria-label="{{ $d->acName }} — ফর্ম ও আবেদন" title="ফর্ম ও আবেদন (এটিএম, চেক বই, ডরমেন্ট)"><i class="fa-solid fa-file-signature" aria-hidden="true"></i></a>
                                        @if($canEdit)
                                            <form method="POST" action="{{ route('acLegacy', ['id' => $d->id]) }}" style="display:inline">@csrf<button type="submit" class="bm-icon-btn" aria-label="{{ $d->acName }} — {{ $d->is_legacy ? 'নতুন হিসেবে ফেরান' : 'পুরনো অ্যাকাউন্ট হিসেবে চিহ্নিত করুন' }}" title="{{ $d->is_legacy ? 'নতুন হিসেবে ফেরান' : 'পুরনো অ্যাকাউন্ট (গণনায় ধরবে না)' }}"><i class="fa-solid {{ $d->is_legacy ? 'fa-rotate-left' : 'fa-clock-rotate-left' }}" aria-hidden="true"></i></button></form>
                                            <a href="{{ route('acEdit', ['id' => $d->id]) }}" class="bm-icon-btn" aria-label="{{ $d->acName }} — পরিবর্তন" title="পরিবর্তন"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
                                            <a data-method="post" href="{{ route('acDelete', ['id' => $d->id]) }}" onclick="return confirm('{{ $d->acName }}-এর অ্যাকাউন্টটি মুছে ফেলবেন?')" class="bm-icon-btn bm-icon-btn-danger" aria-label="{{ $d->acName }} — মুছুন" title="মুছুন"><i class="fa-solid fa-trash" aria-hidden="true"></i></a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>
</div>

@push('scripts')
<script>
    // ধরন অনুযায়ী ফিল্টার (তৃতীয় কলাম)
    $(function () {
        var table = $('#accountListTable');
        if (!table.length) { return; }
        var dt = table.DataTable();
        $('[data-type-filter]').on('click', function () {
            $('[data-type-filter]').removeClass('is-active');
            $(this).addClass('is-active');
            var value = $(this).data('type-filter');
            dt.column(2).search(value || '', false, false).draw();
        });
    });
</script>
@endpush
@endsection
