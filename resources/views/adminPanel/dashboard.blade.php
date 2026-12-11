@extends('adminPanel.include')
@section('calculasTitle') হোম @endsection
@section('calculasBody')
@php
    $money = fn ($v) => \App\Support\BnFormat::money($v);
    $bn = fn ($v) => \App\Support\BnFormat::digits($v);
@endphp

@if(session()->has('success'))
    <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <span>{{ session()->get('success') }}</span></div>
@endif
@if(session()->has('error'))
    <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ session()->get('error') }}</span></div>
@endif

<div class="bm-home">
    {{-- দ্রুত যান --}}
    @if(!empty($quickAccess))
    <section class="bm-section" aria-labelledby="quick-title">
        <div class="bm-section-heading bm-c-student">
            <span class="bm-section-icon"><i class="fa-solid fa-bolt" aria-hidden="true"></i></span>
            <h2 id="quick-title">দ্রুত যান</h2>
        </div>
        <nav class="bm-tile-grid bm-tile-grid-quick" aria-label="দ্রুত যান" @if(count($quickAccess) <= 10) style="--cols: {{ count($quickAccess) }}; --half: {{ (int) ceil(count($quickAccess) / 2) }}" @endif>
            @foreach($quickAccess as $item)
                <a class="bm-tile bm-c-{{ $item['palette'] }}" href="{{ route($item['route']) }}">
                    <span class="bm-tile-icon"><i class="fa-solid {{ $item['icon'] }}" aria-hidden="true"></i></span>
                    <span class="bm-tile-name">{{ $item['label'] }}</span>
                    <span class="bm-tile-hint">{{ $item['hint'] }}</span>
                </a>
            @endforeach
        </nav>
    </section>
    @endif

    {{-- মডিউল --}}
    <section class="bm-section" aria-labelledby="modules-title">
        <div class="bm-section-heading bm-c-academic">
            <span class="bm-section-icon"><i class="fa-solid fa-layer-group" aria-hidden="true"></i></span>
            <h2 id="modules-title">মডিউল</h2>
        </div>
        <div class="bm-tile-grid bm-tile-grid-modules" @if(count($modules) <= 8) style="--cols: {{ count($modules) }}; --half: {{ (int) ceil(count($modules) / 2) }}" @endif>
            @foreach($modules as $module)
                <a class="bm-tile bm-tile-module bm-c-{{ $module['palette'] }}" href="{{ route('module', $module['slug']) }}">
                    <span class="bm-tile-icon bm-tile-icon-solid"><i class="fa-solid {{ $module['icon'] }}" aria-hidden="true"></i></span>
                    <span class="bm-tile-name">{{ $module['label'] }}</span>
                    <span class="bm-count">{{ $bn(count($module['items'])) }} টি মেনু</span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- আজকের সারসংক্ষেপ --}}
    <section class="bm-section" aria-labelledby="overview-title">
        <h2 class="bm-subheading" id="overview-title">
            আজকের সারসংক্ষেপ
            @unless($stats['isCashier'])<small>সব ক্যাশিয়ারের মোট</small>@endunless
        </h2>
        <div class="bm-overview">
            <div class="bm-stat bm-c-finance">
                <span class="bm-stat-icon"><i class="fa-solid fa-money-bill" aria-hidden="true"></i></span>
                <span class="bm-stat-label">ওপেনিং ব্যালেন্স</span>
                <span class="bm-stat-value">৳ {{ $money($stats['opening']) }}</span>
                <span class="bm-stat-hint">লিকুইড ব্যালেন্স</span>
            </div>
            <div class="bm-stat bm-c-attendance">
                <span class="bm-stat-icon"><i class="fa-solid fa-wallet" aria-hidden="true"></i></span>
                <span class="bm-stat-label">ওপেনিং ক্যাশ</span>
                <span class="bm-stat-value">৳ {{ $money($stats['openingCash']) }}</span>
                <span class="bm-stat-hint">হাতে নগদ</span>
            </div>
            <div class="bm-stat bm-c-student">
                <span class="bm-stat-icon"><i class="fa-solid fa-arrow-down" aria-hidden="true"></i></span>
                <span class="bm-stat-label">আজকের জমা</span>
                <span class="bm-stat-value bm-text-credit">৳ {{ $money($stats['credit']) }}</span>
                <span class="bm-stat-hint">{{ $bn($stats['creditCount']) }} টি লেনদেন</span>
            </div>
            <div class="bm-stat bm-c-result">
                <span class="bm-stat-icon"><i class="fa-solid fa-arrow-up" aria-hidden="true"></i></span>
                <span class="bm-stat-label">আজকের উত্তোলন</span>
                <span class="bm-stat-value bm-text-debit">৳ {{ $money($stats['debit']) }}</span>
                <span class="bm-stat-hint">{{ $bn($stats['debitCount']) }} টি লেনদেন</span>
            </div>
            <div class="bm-stat bm-c-academic">
                <span class="bm-stat-icon"><i class="fa-solid fa-calculator" aria-hidden="true"></i></span>
                <span class="bm-stat-label">ফাইনাল হিসাব</span>
                <span class="bm-stat-value">৳ {{ $money($stats['final']) }}</span>
                <span class="bm-stat-hint">ওপেনিং + জমা − উত্তোলন</span>
            </div>
            <div class="bm-stat bm-c-system">
                <span class="bm-stat-icon"><i class="fa-solid fa-lock" aria-hidden="true"></i></span>
                <span class="bm-stat-label">দিনের অবস্থা</span>
                @if($stats['isCashier'])
                    @if($stats['closedToday'] > 0)
                        <span class="bm-pill bm-pill-closed">ক্লোজ হয়েছে</span>
                    @else
                        <span class="bm-pill bm-pill-open">খোলা আছে</span>
                    @endif
                    <span class="bm-stat-hint">রিপোর্ট পেজ থেকে ক্লোজ করুন</span>
                @else
                    <span class="bm-pill {{ $stats['cashierCount'] > 0 && $stats['closedToday'] >= $stats['cashierCount'] ? 'bm-pill-closed' : 'bm-pill-open' }}">{{ $bn($stats['closedToday']) }} / {{ $bn($stats['cashierCount']) }} ক্লোজড</span>
                    <span class="bm-stat-hint">ক্যাশিয়ার অনুযায়ী</span>
                @endif
            </div>
        </div>
    </section>

    {{-- আজ এক নজরে --}}
    <section class="bm-section" aria-labelledby="glance-title">
        <h2 class="bm-subheading" id="glance-title">আজ এক নজরে</h2>
        <div class="bm-glance">
            <div class="bm-card bm-glance-main bm-c-finance">
                <div class="bm-card-head">
                    <span class="bm-card-icon"><i class="fa-solid fa-chart-column" aria-hidden="true"></i></span>
                    <h3>ঘণ্টা অনুযায়ী জমা ও উত্তোলন</h3>
                    <a href="{{ route('generateReport') }}">রিপোর্ট</a>
                </div>
                <div class="bm-legend">
                    <span><i class="bm-swatch bm-swatch-credit"></i>জমা</span>
                    <span><i class="bm-swatch bm-swatch-debit"></i>উত্তোলন</span>
                </div>
                @if(collect($hourly)->sum(fn ($h) => $h['credit'] + $h['debit']) > 0)
                    <div class="bm-bars" role="img" aria-label="ঘণ্টা অনুযায়ী জমা ও উত্তোলনের চার্ট">
                        @foreach($hourly as $row)
                            <div class="bm-bar-group" title="{{ $row['label'] }} — জমা {{ $money($row['credit']) }}, উত্তোলন {{ $money($row['debit']) }}">
                                <div class="bm-bar-pair">
                                    <span class="bm-bar bm-bar-credit" style="height: {{ max($row['creditPct'], $row['credit'] > 0 ? 3 : 0) }}%"></span>
                                    <span class="bm-bar bm-bar-debit" style="height: {{ max($row['debitPct'], $row['debit'] > 0 ? 3 : 0) }}%"></span>
                                </div>
                                <span class="bm-bar-label">{{ $row['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="bm-empty">আজ এখনো কোনো লেনদেন হয়নি</p>
                @endif
            </div>

            <div class="bm-card bm-glance-side bm-c-result">
                <div class="bm-card-head">
                    <span class="bm-card-icon"><i class="fa-solid fa-bell" aria-hidden="true"></i></span>
                    <h3>যা দেখা দরকার</h3>
                </div>
                @if(!empty($attention))
                    <ul class="bm-list">
                        @foreach($attention as $item)
                            <li class="bm-c-{{ $item['palette'] }}">
                                <a href="{{ route($item['route']) }}">
                                    <span class="bm-list-icon"><i class="fa-solid {{ $item['icon'] }}" aria-hidden="true"></i></span>
                                    <span class="bm-list-text">{{ $item['label'] }}</span>
                                    <strong class="bm-list-count">{{ $bn($item['count']) }}</strong>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="bm-empty"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> সব কিছু ঠিক আছে</p>
                @endif

                <div class="bm-latest">
                    <h4>সর্বশেষ লেনদেন</h4>
                    @forelse($latest as $txn)
                        <div class="bm-latest-row">
                            <span class="bm-dot {{ $txn->txnType === 'Credit' ? 'bm-dot-credit' : 'bm-dot-debit' }}" aria-hidden="true"></span>
                            <span class="bm-latest-text">
                                {{ $txn->details ?: ($txn->txnType === 'Credit' ? 'জমা' : 'উত্তোলন') }}
                                <small>· {{ $txn->created_at->format('h:i A') }}@unless($stats['isCashier']) · {{ $cashierNames[$txn->employee_id] ?? '' }}@endunless</small>
                            </span>
                            <strong class="{{ $txn->txnType === 'Credit' ? 'bm-text-credit' : 'bm-text-debit' }}">{{ $money($txn->amount) }}</strong>
                        </div>
                    @empty
                        <p class="bm-empty">আজ এখনো কোনো লেনদেন নেই</p>
                    @endforelse
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
