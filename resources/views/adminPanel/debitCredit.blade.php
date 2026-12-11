@extends('adminPanel.include')
@section('calculasTitle') জমা ও উত্তোলন @endsection
@section('calculasBody')
@php
    $amountFmt = fn ($v) => \App\Support\BnFormat::amount($v);
    $bn = fn ($v) => \App\Support\BnFormat::digits($v);
    $canCash = Session::has('cashier') || Session::has('superAdmin');
@endphp

<div class="bm-page bm-c-student">
@if($canCash)
    @php
        $cashiers = collect();
        $selectedCashierId = null;
        if (Session::has('superAdmin')) {
            $cashiers = \App\Models\BankEmployee::where('profileType', 4)->orderBy('name')->get(['id', 'name']);
            $cashierIds = $cashiers->pluck('id')->map(fn ($id) => (int) $id)->all();
            $selectedCashierId = (int) request()->get('cashierId', $cashierIds[0] ?? 0);
            if (!in_array($selectedCashierId, $cashierIds, true)) {
                $selectedCashierId = $cashierIds[0] ?? null;
            }
        }

        // এডিট মোডে কন্ট্রোলার $data হিসেবে লেনদেনটি পাঠায়
        $editing = isset($data);
        $dcId = $editing ? $data->id : '';
        $amount = $editing ? (float) $data->amount : '';
        $details = $editing ? $data->details : '';
        $txnType = old('txnType', $editing ? $data->txnType : '');

        $listCashierId = $editing ? (int) $data->employee_id : (Session::has('superAdmin') ? $selectedCashierId : (int) $employee_id);
        $entryEmployeeId = $listCashierId;
        $dayClosed = \App\Support\DayCloseGuard::isClosed($listCashierId, now());

        $transactions = \App\Models\DebitCredit::whereDate('created_at', now()->toDateString())
            ->where('employee_id', $listCashierId)
            ->orderBy('id', 'desc')
            ->get();
        $credits = $transactions->where('txnType', 'Credit');
        $debits = $transactions->where('txnType', 'Debit');
        $net = (float) $credits->sum('amount') - (float) $debits->sum('amount');
        $quickNotes = ['ক্যাশ জমা', 'ক্যাশ উত্তোলন', 'রেমিট্যান্স পেমেন্ট', 'বিল কালেকশন', 'ফান্ড ট্রান্সফার', 'অফিস খরচ'];
    @endphp

    {{-- পেজের মাথা --}}
    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid fa-right-left" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>জমা ও উত্তোলন</h1>
            <p>আজকের প্রতিটি জমা (ক্রেডিট) ও উত্তোলন (ডেবিট) এন্ট্রি দিন এবং তালিকা দেখুন।</p>
        </div>
        <div class="bm-head-actions">
            @if(Session::has('superAdmin') && !$editing)
                <form method="GET" action="{{ route('debitCredit') }}">
                    <label class="bm-picker">
                        <i class="fa-solid fa-user-tie" aria-hidden="true"></i>
                        <select name="cashierId" onchange="this.form.submit()" aria-label="ক্যাশিয়ার বাছাই করুন">
                            @forelse($cashiers as $cashier)
                                <option value="{{ $cashier->id }}" @selected((int) $selectedCashierId === (int) $cashier->id)>{{ $cashier->name }}</option>
                            @empty
                                <option value="">কোনো ক্যাশিয়ার নেই</option>
                            @endforelse
                        </select>
                    </label>
                    <noscript><button type="submit" class="bm-btn bm-btn-ghost bm-btn-sm">দেখুন</button></noscript>
                </form>
            @endif
            <span class="bm-chip"><i class="fa-regular fa-calendar" aria-hidden="true"></i> {{ \App\Support\BnFormat::date() }}</span>
            @if($dayClosed)
                <span class="bm-chip bm-chip-closed"><i class="fa-solid fa-lock" aria-hidden="true"></i> দিন ক্লোজড</span>
            @else
                <span class="bm-chip bm-chip-open"><i class="fa-solid fa-lock-open" aria-hidden="true"></i> দিন খোলা</span>
            @endif
        </div>
    </header>

    @if(session()->has('success'))
        <div class="alert alert-success mb-0"><i class="fa-solid fa-circle-check"></i> <span>{{ session()->get('success') }}</span></div>
    @endif
    @if(session()->has('error'))
        <div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ session()->get('error') }}</span></div>
    @endif

    {{-- আজকের সারসংক্ষেপ --}}
    <div class="bm-kpis">
        <div class="bm-kpi bm-c-student">
            <span class="bm-kpi-icon"><i class="fa-solid fa-arrow-down" aria-hidden="true"></i></span>
            <div class="bm-kpi-body"><span class="bm-kpi-label">আজকের জমা</span><span class="bm-kpi-value bm-text-credit">৳ {{ $amountFmt($credits->sum('amount')) }}</span><span class="bm-kpi-hint">{{ $bn($credits->count()) }} টি লেনদেন</span></div>
        </div>
        <div class="bm-kpi bm-c-result">
            <span class="bm-kpi-icon"><i class="fa-solid fa-arrow-up" aria-hidden="true"></i></span>
            <div class="bm-kpi-body"><span class="bm-kpi-label">আজকের উত্তোলন</span><span class="bm-kpi-value bm-text-debit">৳ {{ $amountFmt($debits->sum('amount')) }}</span><span class="bm-kpi-hint">{{ $bn($debits->count()) }} টি লেনদেন</span></div>
        </div>
        <div class="bm-kpi bm-c-academic bm-kpi-strong">
            <span class="bm-kpi-icon"><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i></span>
            <div class="bm-kpi-body"><span class="bm-kpi-label">নিট (জমা − উত্তোলন)</span><span class="bm-kpi-value">{{ $net < 0 ? '−' : '' }}৳ {{ $amountFmt(abs($net)) }}</span><span class="bm-kpi-hint">মোট {{ $bn($transactions->count()) }} টি লেনদেন</span></div>
        </div>
    </div>

    <div class="bm-layout bm-layout-wide">
        {{-- ===== এন্ট্রি ফর্ম ===== --}}
        <section class="bm-panel">
            <div class="bm-panel-head bm-c-{{ $editing ? 'academic' : 'student' }}">
                <span class="bm-card-icon"><i class="fa-solid {{ $editing ? 'fa-pen' : 'fa-plus' }}" aria-hidden="true"></i></span>
                <h2>{{ $editing ? 'লেনদেন পরিবর্তন' : 'নতুন লেনদেন' }}</h2>
            </div>

            @if($dayClosed && !$editing)
                <div class="bm-panel-body">
                    <div class="bm-banner bm-c-system">
                        <i class="fa-solid fa-lock" aria-hidden="true"></i>
                        <div><strong>আজকের হিসাব ক্লোজ করা হয়েছে</strong>নতুন লেনদেন যোগ বা পরিবর্তন করা যাবে না। প্রয়োজনে সুপার অ্যাডমিন রিপোর্ট পেজ থেকে দিনটি রিওপেন করতে পারবেন।</div>
                    </div>
                </div>
            @else
                <form class="bm-panel-body bm-form" method="POST" action="{{ route('saveDebitCredit') }}">
                    @csrf
                    <input type="hidden" name="dcId" value="{{ $dcId }}">
                    <input type="hidden" name="employeeId" value="{{ $entryEmployeeId }}">

                    @if($editing)
                        <div class="bm-banner bm-c-academic">
                            <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                            <div><strong>লেনদেন #{{ $bn($dcId) }} পরিবর্তন করছেন</strong>{{ $data->created_at->format('h:i A') }}-এ দেওয়া এন্ট্রি।</div>
                        </div>
                    @endif

                    <fieldset class="bm-type-toggle">
                        <legend>লেনদেনের ধরন</legend>
                        <div>
                            <input class="bm-type-credit" type="radio" name="txnType" id="typeCredit" value="Credit" @checked($txnType === 'Credit') required>
                            <label for="typeCredit"><i class="fa-solid fa-arrow-down" aria-hidden="true"></i><span>জমা<small>Credit</small></span></label>
                        </div>
                        <div>
                            <input class="bm-type-debit" type="radio" name="txnType" id="typeDebit" value="Debit" @checked($txnType === 'Debit')>
                            <label for="typeDebit"><i class="fa-solid fa-arrow-up" aria-hidden="true"></i><span>উত্তোলন<small>Debit</small></span></label>
                        </div>
                    </fieldset>

                    <div>
                        <label class="bm-label" for="amount">টাকার পরিমাণ <small>Amount</small></label>
                        <div class="bm-money"><span>৳</span><input type="number" step="0.01" min="0.01" inputmode="decimal" id="amount" name="amount" value="{{ old('amount', $amount) }}" placeholder="0" required @if(!$editing) autofocus @endif></div>
                    </div>

                    <div>
                        <label class="bm-label" for="note">বিবরণ <small>অ্যাকাউন্ট নম্বর, কাজের ধরন ইত্যাদি</small></label>
                        <textarea class="bm-textarea" id="note" name="note" rows="2" maxlength="1000" placeholder="যেমন: ক্যাশ জমা — A/C 1234">{{ old('note', $details) }}</textarea>
                        <div class="bm-quick-notes" aria-label="দ্রুত বিবরণ">
                            @foreach($quickNotes as $note)
                                <button type="button" data-bm-note="{{ $note }}">{{ $note }}</button>
                            @endforeach
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="bm-btn bm-btn-primary"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> {{ $editing ? 'পরিবর্তন সংরক্ষণ' : 'লেনদেন সংরক্ষণ' }}</button>
                        @if($editing)
                            <a href="{{ route('debitCredit', Session::has('superAdmin') ? ['cashierId' => $listCashierId] : []) }}" class="bm-btn bm-btn-ghost">বাতিল</a>
                        @endif
                    </div>
                </form>
            @endif
        </section>

        {{-- ===== আজকের তালিকা ===== --}}
        <section class="bm-panel">
            <div class="bm-panel-head bm-c-academic">
                <span class="bm-card-icon"><i class="fa-solid fa-list" aria-hidden="true"></i></span>
                <h2>আজকের লেনদেন</h2>
                <a class="bm-btn bm-btn-ghost bm-btn-sm" href="{{ route('generateReport', ['cashierId' => $listCashierId, 'date' => now()->toDateString()]) }}"><i class="fa-solid fa-file-invoice" aria-hidden="true"></i> রিপোর্ট</a>
            </div>
            <div class="bm-panel-body">
                @if($transactions->isEmpty())
                    <div class="bm-empty-state">
                        <i class="fa-solid fa-inbox" aria-hidden="true"></i>
                        আজ এখনো কোনো লেনদেন দেওয়া হয়নি
                    </div>
                @else
                    <div class="bm-table-wrap">
                        <table id="transactionTable" class="bm-table datatable" data-order='[[0, "desc"]]'>
                            <thead>
                                <tr>
                                    <th scope="col">সময়</th>
                                    <th scope="col">বিবরণ</th>
                                    <th scope="col">ধরন</th>
                                    <th scope="col" class="bm-num">টাকা</th>
                                    <th scope="col" class="bm-actions"><span class="visually-hidden">কাজ</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($transactions as $d)
                                    <tr @if($editing && (int) $d->id === (int) $dcId) style="outline: 2px solid #4F46E5; outline-offset: -2px;" @endif>
                                        <td class="bm-time" data-order="{{ $d->created_at->timestamp }}">{{ $d->created_at->format('h:i A') }}</td>
                                        <td>{{ $d->details ?: '—' }}</td>
                                        <td>
                                            @if($d->txnType === 'Credit')
                                                <span class="bm-type-pill bm-type-pill-credit"><i class="fa-solid fa-arrow-down" aria-hidden="true"></i> জমা</span>
                                            @else
                                                <span class="bm-type-pill bm-type-pill-debit"><i class="fa-solid fa-arrow-up" aria-hidden="true"></i> উত্তোলন</span>
                                            @endif
                                        </td>
                                        <td class="bm-num"><strong class="{{ $d->txnType === 'Credit' ? 'bm-text-credit' : 'bm-text-debit' }}">{{ $amountFmt($d->amount) }}</strong></td>
                                        <td class="bm-actions">
                                            @if($dayClosed)
                                                <span class="bm-type-pill" style="background:#ECEFF3;color:#475569"><i class="fa-solid fa-lock" aria-hidden="true"></i> ক্লোজড</span>
                                            @else
                                                <a href="{{ route('editDCdata', ['id' => $d->id]) }}" class="bm-icon-btn" aria-label="লেনদেন পরিবর্তন" title="পরিবর্তন"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
                                                <a data-method="post" href="{{ route('delDCdata', ['id' => $d->id]) }}" onclick="return confirm('এই লেনদেনটি মুছে ফেলবেন?')" class="bm-icon-btn bm-icon-btn-danger" aria-label="লেনদেন মুছুন" title="মুছুন"><i class="fa-solid fa-trash" aria-hidden="true"></i></a>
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
@else
    <div class="bm-banner bm-c-student">
        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
        <div><strong>শুধু ক্যাশিয়ার ও সুপার অ্যাডমিনের জন্য</strong>জমা ও উত্তোলন এন্ট্রি ক্যাশিয়াররা দেন। আপনি রিপোর্ট ও অন্যান্য মডিউল ব্যবহার করতে পারবেন।</div>
    </div>
@endif
</div>

@push('scripts')
<script>
    // দ্রুত বিবরণ বাটন: ক্লিক করলে বিবরণের ঘরে বসে যায়
    document.querySelectorAll('[data-bm-note]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var note = document.getElementById('note');
            var text = btn.getAttribute('data-bm-note');
            note.value = note.value.trim() ? note.value.trim() + ' — ' + text : text;
            note.focus();
        });
    });
</script>
@endpush
@endsection
