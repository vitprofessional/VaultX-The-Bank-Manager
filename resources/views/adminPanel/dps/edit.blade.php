@extends('adminPanel.include')
@section('calculasTitle') ডিপিএস পরিবর্তন @endsection
@section('calculasBody')
<div class="bm-page bm-c-result">
    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid fa-pen" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>ডিপিএস পরিবর্তন</h1>
            <p>{{ $dps->customer_name }} — <span class="bm-mono">{{ \App\Support\BnFormat::accountNo($dps->dps_number) }}</span></p>
        </div>
        <div class="bm-head-actions">
            <a href="{{ route('dpsShow', ['id' => $dps->id]) }}" class="bm-btn bm-btn-ghost bm-btn-sm"><i class="fa-solid fa-id-card" aria-hidden="true"></i> বিস্তারিত</a>
        </div>
    </header>

    @if(session()->has('error'))
        <div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ session()->get('error') }}</span></div>
    @endif

    <div class="bm-layout bm-layout-main">
        <section class="bm-panel">
            <div class="bm-panel-head bm-c-result">
                <span class="bm-card-icon"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></span>
                <h2>ডিপিএসের তথ্য</h2>
            </div>
            @include('adminPanel.dps.form', ['dps' => $dps])
        </section>

        <aside class="bm-panel">
            <div class="bm-panel-head bm-c-student">
                <span class="bm-card-icon"><i class="fa-solid fa-calculator" aria-hidden="true"></i></span>
                <h2>সারসংক্ষেপ</h2>
            </div>
            <div class="bm-panel-body">
                <dl class="bm-dl">
                    <dt>গ্রাহক</dt><dd data-sum="name">—</dd>
                    <dt>মাসিক কিস্তি</dt><dd data-sum="amount">—</dd>
                    <dt>মেয়াদ</dt><dd data-sum="term">—</dd>
                    <dt>প্রথম কিস্তি</dt><dd data-sum="first">—</dd>
                    <dt>শেষ কিস্তি</dt><dd data-sum="last">—</dd>
                    <dt>মেয়াদপূর্তি</dt><dd data-sum="maturity">—</dd>
                    <dt>মোট জমা দেবেন</dt><dd data-sum="total">—</dd>
                </dl>
                <p class="bm-help mb-0">শেষ কিস্তি আর মেয়াদপূর্তির তারিখ নিজে থেকে হিসাব হয়। মেয়াদপূর্তিতে কত পাবেন, তা ব্যাংকের চার্ট অনুযায়ী আলাদা।</p>
            </div>
        </aside>
    </div>
</div>
@endsection
