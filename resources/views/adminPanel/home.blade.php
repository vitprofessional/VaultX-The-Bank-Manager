@extends('adminPanel.include')
@section('calculasTitle') দৈনিক ওপেনিং হিসাব @endsection
@section('calculasBody')
@php
    $amount = fn ($v) => \App\Support\BnFormat::amount($v);
    $bn = fn ($v) => \App\Support\BnFormat::digits($v);
    $canCash = Session::has('cashier') || Session::has('superAdmin');
@endphp

<div class="bm-page bm-c-finance">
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
            $data = \App\Models\BankCapital::whereDate('created_at', now()->toDateString())
                ->where('employee_id', $selectedCashierId)->orderBy('id', 'desc')->first();
        } else {
            $data = \App\Models\BankCapital::whereDate('created_at', now()->toDateString())
                ->where('employee_id', $employee_id)->first();
        }

        // এডিট মোডে কন্ট্রোলার থেকে আসা রেকর্ডই দেখানো হবে
        if (isset($editRecord)) {
            $data = $editRecord;
        }

        $ownerId = isset($data) ? (int) $data->employee_id : (int) ($selectedCashierId ?: $employee_id);
        $recordDate = isset($data) ? $data->created_at->copy() : now();
        $entryEmployeeId = $ownerId;

        $dayTxns = \App\Models\DebitCredit::whereDate('created_at', $recordDate->toDateString())
            ->where('employee_id', $ownerId)->get(['amount', 'txnType']);
        $creditTotal = (float) $dayTxns->where('txnType', 'Credit')->sum('amount');
        $debitTotal = (float) $dayTxns->where('txnType', 'Debit')->sum('amount');

        $liquid = isset($data) ? (float) $data->ob : 0;
        $handCash = isset($data) ? (float) $data->cb : 0;
        $hasEod = isset($data) && $data->lastBalance !== null && $data->lastBalance !== '';
        $lastBalance = $hasEod ? (float) $data->lastBalance : null;
        $openingTotal = $liquid + $handCash;
        $finalAmount = $openingTotal + $creditTotal - $debitTotal;
        $eodCash = $hasEod ? $finalAmount - $lastBalance : null;
        $isClosed = !empty($todayClosed);
    @endphp

    {{-- পেজের মাথা --}}
    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid fa-calculator" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>দৈনিক ওপেনিং হিসাব</h1>
            <p>দিনের শুরুর লিকুইড ব্যালেন্স ও হাতে নগদ, আর দিন শেষের EOD ব্যালেন্স।</p>
        </div>
        <div class="bm-head-actions">
            @if(Session::has('superAdmin') && !isset($capitalId))
                <form method="GET" action="{{ route('cashBook') }}">
                    <label class="bm-picker">
                        <i class="fa-solid fa-user-tie" aria-hidden="true"></i>
                        <span class="visually-hidden">ক্যাশিয়ার</span>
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
            <span class="bm-chip"><i class="fa-regular fa-calendar" aria-hidden="true"></i> {{ \App\Support\BnFormat::date($recordDate) }}</span>
            @if($isClosed)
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

    <div class="bm-layout bm-layout-main">
        <div class="bm-page">
            @if(isset($capitalId))
                {{-- ===== এডিট ফর্ম ===== --}}
                <div class="bm-banner bm-c-academic">
                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                    <div><strong>হিসাব পরিবর্তন করছেন</strong>{{ \App\Support\BnFormat::date($recordDate) }} তারিখের ওপেনিং ও EOD ব্যালেন্স। দিন শেষে EOD ব্যালেন্স দিলে তবেই দিন ক্লোজ করা যাবে।</div>
                </div>
                <section class="bm-panel">
                    <div class="bm-panel-head bm-c-finance">
                        <span class="bm-card-icon"><i class="fa-solid fa-pen" aria-hidden="true"></i></span>
                        <h2>ওপেনিং ও EOD ব্যালেন্স</h2>
                    </div>
                    <form class="bm-panel-body bm-form" method="POST" action="{{ route('updateCalculas') }}" data-bm-calc
                          data-credit="{{ $creditTotal }}" data-debit="{{ $debitTotal }}">
                        @csrf
                        <input type="hidden" name="capitalId" value="{{ $capitalId }}">
                        <div class="bm-form-row">
                            <div>
                                <label class="bm-label" for="liquid">লিকুইড ব্যালেন্স <small>Liquid Balance</small></label>
                                <div class="bm-money"><span>৳</span><input type="number" step="0.01" min="0" inputmode="decimal" id="liquid" name="liquid" value="{{ old('liquid', $liquid) }}" required></div>
                            </div>
                            <div>
                                <label class="bm-label" for="handCash">হাতে নগদ <small>Hand Cash</small></label>
                                <div class="bm-money"><span>৳</span><input type="number" step="0.01" min="0" inputmode="decimal" id="handCash" name="handCash" value="{{ old('handCash', $handCash) }}" required></div>
                            </div>
                        </div>
                        <div>
                            <label class="bm-label" for="lastBalance">EOD ব্যালেন্স <small>দিন শেষের লিকুইড ব্যালেন্স (Last Balance)</small></label>
                            <div class="bm-money"><span>৳</span><input type="number" step="0.01" min="0" inputmode="decimal" id="lastBalance" name="lastBalance" value="{{ old('lastBalance', $lastBalance) }}" placeholder="দিন শেষে দিন" required></div>
                            <p class="bm-help">আজকের জমা ৳ {{ $amount($creditTotal) }}, উত্তোলন ৳ {{ $amount($debitTotal) }} — এগুলো হিসাবে যোগ হয়ে নিচে EOD ক্যাশ দেখাবে।</p>
                        </div>
                        <div class="bm-preview" aria-live="polite">
                            <span>ওপেনিং মোট <strong data-out="opening">৳ {{ $amount($openingTotal) }}</strong></span>
                            <span>ফাইনাল হিসাব <strong data-out="final">৳ {{ $amount($finalAmount) }}</strong></span>
                            <span>EOD ক্যাশ <strong data-out="eodCash">{{ $hasEod ? '৳ ' . $amount($eodCash) : '—' }}</strong></span>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" class="bm-btn bm-btn-primary"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> পরিবর্তন সংরক্ষণ</button>
                            <a href="{{ route('cashBook', Session::has('superAdmin') ? ['cashierId' => $ownerId] : []) }}" class="bm-btn bm-btn-ghost">বাতিল</a>
                        </div>
                    </form>
                </section>

            @elseif(isset($data))
                {{-- ===== আজকের রেকর্ড আছে ===== --}}
                <div class="bm-kpis">
                    <div class="bm-kpi bm-c-finance">
                        <span class="bm-kpi-icon"><i class="fa-solid fa-building-columns" aria-hidden="true"></i></span>
                        <div class="bm-kpi-body"><span class="bm-kpi-label">লিকুইড ব্যালেন্স</span><span class="bm-kpi-value">৳ {{ $amount($liquid) }}</span><span class="bm-kpi-hint">দিনের শুরুতে</span></div>
                    </div>
                    <div class="bm-kpi bm-c-attendance">
                        <span class="bm-kpi-icon"><i class="fa-solid fa-wallet" aria-hidden="true"></i></span>
                        <div class="bm-kpi-body"><span class="bm-kpi-label">হাতে নগদ</span><span class="bm-kpi-value">৳ {{ $amount($handCash) }}</span><span class="bm-kpi-hint">দিনের শুরুতে</span></div>
                    </div>
                    <div class="bm-kpi bm-c-academic bm-kpi-strong">
                        <span class="bm-kpi-icon"><i class="fa-solid fa-plus" aria-hidden="true"></i></span>
                        <div class="bm-kpi-body"><span class="bm-kpi-label">ওপেনিং মোট</span><span class="bm-kpi-value">৳ {{ $amount($openingTotal) }}</span><span class="bm-kpi-hint">লিকুইড + নগদ</span></div>
                    </div>
                </div>

                <section class="bm-panel">
                    <div class="bm-panel-head bm-c-result">
                        <span class="bm-card-icon"><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i></span>
                        <h2>আজকের চলতি হিসাব</h2>
                    </div>
                    <div class="bm-panel-body">
                        <div class="bm-kpis">
                            <div class="bm-kpi bm-c-student">
                                <span class="bm-kpi-icon"><i class="fa-solid fa-arrow-down" aria-hidden="true"></i></span>
                                <div class="bm-kpi-body"><span class="bm-kpi-label">মোট জমা</span><span class="bm-kpi-value bm-text-credit">৳ {{ $amount($creditTotal) }}</span><span class="bm-kpi-hint">{{ $bn($dayTxns->where('txnType', 'Credit')->count()) }} টি লেনদেন</span></div>
                            </div>
                            <div class="bm-kpi bm-c-result">
                                <span class="bm-kpi-icon"><i class="fa-solid fa-arrow-up" aria-hidden="true"></i></span>
                                <div class="bm-kpi-body"><span class="bm-kpi-label">মোট উত্তোলন</span><span class="bm-kpi-value bm-text-debit">৳ {{ $amount($debitTotal) }}</span><span class="bm-kpi-hint">{{ $bn($dayTxns->where('txnType', 'Debit')->count()) }} টি লেনদেন</span></div>
                            </div>
                            <div class="bm-kpi bm-c-finance bm-kpi-strong">
                                <span class="bm-kpi-icon"><i class="fa-solid fa-equals" aria-hidden="true"></i></span>
                                <div class="bm-kpi-body"><span class="bm-kpi-label">ফাইনাল হিসাব</span><span class="bm-kpi-value">৳ {{ $amount($finalAmount) }}</span><span class="bm-kpi-hint">ওপেনিং + জমা − উত্তোলন</span></div>
                            </div>
                        </div>
                    </div>
                    <div class="bm-panel-foot">
                        @if($hasEod)
                            <span class="bm-chip"><i class="fa-solid fa-building-columns" aria-hidden="true"></i> EOD ব্যালেন্স ৳ {{ $amount($lastBalance) }}</span>
                            <span class="bm-chip bm-chip-closed"><i class="fa-solid fa-wallet" aria-hidden="true"></i> EOD ক্যাশ ৳ {{ $amount($eodCash) }}</span>
                        @else
                            <span class="bm-chip bm-chip-open"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> EOD ব্যালেন্স এখনো দেওয়া হয়নি</span>
                        @endif
                    </div>
                </section>

                @if($isClosed)
                    <div class="bm-banner bm-c-system">
                        <i class="fa-solid fa-lock" aria-hidden="true"></i>
                        <div><strong>আজকের হিসাব ক্লোজ করা হয়েছে</strong>পরিবর্তন করতে সুপার অ্যাডমিনকে রিপোর্ট পেজ থেকে দিনটি রিওপেন করতে হবে।</div>
                    </div>
                @else
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('editCalculas', ['id' => $data->id]) }}" class="bm-btn bm-btn-primary">
                            <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> {{ $hasEod ? 'হিসাব পরিবর্তন' : 'EOD ব্যালেন্স দিন / পরিবর্তন' }}
                        </a>
                        <a href="{{ route('debitCredit', Session::has('superAdmin') ? ['cashierId' => $ownerId] : []) }}" class="bm-btn bm-btn-ghost">
                            <i class="fa-solid fa-right-left" aria-hidden="true"></i> জমা ও উত্তোলন
                        </a>
                    </div>
                @endif

            @else
                {{-- ===== নতুন ওপেনিং ===== --}}
                @if(!empty($openingSuggestion))
                    <div class="bm-banner bm-c-finance">
                        <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
                        <div>
                            <strong>আগের দিনের হিসাব থেকে বসানো হয়েছে</strong>
                            {{ \App\Support\BnFormat::date(\Carbon\Carbon::parse($openingSuggestion['date'])) }} তারিখের {{ $openingSuggestion['closed'] ? 'ক্লোজিং' : 'EOD' }} হিসাব থেকে আজকের ওপেনিং বসানো হয়েছে। মিলিয়ে দেখে প্রয়োজনে বদলে নিন।
                        </div>
                    </div>
                @else
                    <div class="bm-banner bm-c-student">
                        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                        <div><strong>আজকের ওপেনিং এখনো দেওয়া হয়নি</strong>দিনের শুরুর লিকুইড ব্যালেন্স ও হাতে নগদ দিয়ে হিসাব শুরু করুন।</div>
                    </div>
                @endif

                <section class="bm-panel">
                    <div class="bm-panel-head bm-c-finance">
                        <span class="bm-card-icon"><i class="fa-solid fa-plus" aria-hidden="true"></i></span>
                        <h2>আজকের ওপেনিং</h2>
                    </div>
                    <form class="bm-panel-body bm-form" method="POST" action="{{ route('saveCalculas') }}" data-bm-calc data-credit="0" data-debit="0">
                        @csrf
                        <input type="hidden" name="employeeId" value="{{ $entryEmployeeId }}">
                        <div class="bm-form-row">
                            <div>
                                <label class="bm-label" for="liquid">লিকুইড ব্যালেন্স <small>Liquid Balance</small></label>
                                <div class="bm-money"><span>৳</span><input type="number" step="0.01" min="0" inputmode="decimal" id="liquid" name="liquid" placeholder="0" value="{{ old('liquid', isset($openingSuggestion) ? round($openingSuggestion['liquid'], 2) : '') }}" autofocus required></div>
                            </div>
                            <div>
                                <label class="bm-label" for="handCash">হাতে নগদ <small>Hand Cash</small></label>
                                <div class="bm-money"><span>৳</span><input type="number" step="0.01" min="0" inputmode="decimal" id="handCash" name="handCash" placeholder="0" value="{{ old('handCash', isset($openingSuggestion) ? round($openingSuggestion['handCash'], 2) : '') }}" required></div>
                            </div>
                        </div>
                        <div class="bm-preview" aria-live="polite">
                            <span>ওপেনিং মোট</span>
                            <strong data-out="opening">৳ {{ isset($openingSuggestion) ? $amount($openingSuggestion['liquid'] + $openingSuggestion['handCash']) : '0' }}</strong>
                        </div>
                        <div>
                            <button type="submit" class="bm-btn bm-btn-primary"><i class="fa-solid fa-check" aria-hidden="true"></i> ওপেনিং সংরক্ষণ</button>
                        </div>
                    </form>
                </section>
            @endif
        </div>

        {{-- ===== দিনের কাজের ধাপ ===== --}}
        <aside class="bm-panel">
            <div class="bm-panel-head bm-c-attendance">
                <span class="bm-card-icon"><i class="fa-solid fa-list-check" aria-hidden="true"></i></span>
                <h2>দিনের কাজের ধাপ</h2>
            </div>
            <div class="bm-panel-body">
                @php
                    $txnCount = $dayTxns->count();
                    $steps = [
                        ['done' => isset($data), 'title' => 'ওপেনিং দিন', 'hint' => isset($data) ? '৳ ' . $amount($openingTotal) . ' দিয়ে শুরু' : 'লিকুইড ব্যালেন্স ও হাতে নগদ', 'link' => null],
                        ['done' => $txnCount > 0, 'title' => 'জমা ও উত্তোলন এন্ট্রি', 'hint' => $txnCount > 0 ? $bn($txnCount) . ' টি লেনদেন হয়েছে' : 'এখনো কোনো লেনদেন নেই', 'link' => ['debitCredit', Session::has('superAdmin') ? ['cashierId' => $ownerId] : [], 'এন্ট্রি দিন']],
                        ['done' => $hasEod, 'title' => 'EOD ব্যালেন্স দিন', 'hint' => $hasEod ? '৳ ' . $amount($lastBalance) : 'দিন শেষের লিকুইড ব্যালেন্স', 'link' => (isset($data) && !$hasEod && !$isClosed && !isset($capitalId)) ? ['editCalculas', ['id' => $data->id], 'দিন'] : null],
                        ['done' => $isClosed, 'title' => 'দিন ক্লোজ', 'hint' => $isClosed ? 'হিসাব লক হয়েছে' : 'রিপোর্ট পেজ থেকে', 'link' => $isClosed ? null : ['generateReport', ['cashierId' => $ownerId, 'date' => $recordDate->toDateString()], 'রিপোর্ট']],
                    ];
                @endphp
                <ol class="bm-steps">
                    @foreach($steps as $i => $step)
                        <li class="{{ $step['done'] ? 'bm-step-done' : '' }}">
                            <span class="bm-step-mark" aria-hidden="true">@if($step['done'])<i class="fa-solid fa-check"></i>@else{{ $bn($i + 1) }}@endif</span>
                            <span class="bm-step-text">{{ $step['title'] }}<small>{{ $step['hint'] }}</small><span class="visually-hidden">{{ $step['done'] ? '(সম্পন্ন)' : '(বাকি)' }}</span></span>
                            @if($step['link'])
                                <a href="{{ route($step['link'][0], $step['link'][1]) }}">{{ $step['link'][2] }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </div>
        </aside>
    </div>
@else
    <div class="bm-banner bm-c-student">
        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
        <div><strong>শুধু ক্যাশিয়ার ও সুপার অ্যাডমিনের জন্য</strong>দৈনিক নগদ হিসাব ক্যাশিয়াররা দেন। আপনি রিপোর্ট, অ্যাকাউন্ট ও অন্যান্য মডিউল ব্যবহার করতে পারবেন।</div>
    </div>
@endif
</div>

@push('scripts')
<script>
    // ফর্মে টাকা লিখলে সঙ্গে সঙ্গে মোট হিসাব দেখানো
    (function () {
        function fmt(n) {
            var neg = n < 0; n = Math.abs(Math.round(n * 100) / 100);
            var parts = n.toFixed(n % 1 ? 2 : 0).split('.');
            var w = parts[0], last3 = w.slice(-3), rest = w.slice(0, -3);
            if (rest) { last3 = ',' + last3; rest = rest.replace(/\B(?=(\d{2})+(?!\d))/g, ','); }
            return (neg ? '-' : '') + '৳ ' + rest + last3 + (parts[1] ? '.' + parts[1] : '');
        }
        document.querySelectorAll('form[data-bm-calc]').forEach(function (form) {
            var credit = parseFloat(form.dataset.credit || 0), debit = parseFloat(form.dataset.debit || 0);
            function val(name) { var el = form.querySelector('[name="' + name + '"]'); return el && el.value !== '' ? parseFloat(el.value) : null; }
            function out(key, text) { var el = form.querySelector('[data-out="' + key + '"]'); if (el) { el.textContent = text; } }
            function update() {
                var opening = (val('liquid') || 0) + (val('handCash') || 0);
                var final = opening + credit - debit;
                out('opening', fmt(opening));
                out('final', fmt(final));
                var last = val('lastBalance');
                out('eodCash', last === null ? '—' : fmt(final - last));
            }
            form.addEventListener('input', update);
        });
    })();
</script>
@endpush
@endsection
