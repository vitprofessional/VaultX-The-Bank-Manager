@extends('adminPanel.include')
@section('calculasTitle') নতুন ডিপিএস @endsection
@section('calculasBody')
<div class="bm-page bm-c-result">
    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid fa-circle-plus" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>নতুন ডিপিএস</h1>
            <p>গ্রাহকের ডিপিএস সফটওয়্যারে তুলুন। আগে থেকে চলমান ডিপিএসও এভাবেই তোলা যাবে।</p>
        </div>
        <div class="bm-head-actions">
            <a href="{{ route('dpsList') }}" class="bm-btn bm-btn-ghost bm-btn-sm"><i class="fa-solid fa-list-check" aria-hidden="true"></i> ডিপিএস তালিকা</a>
        </div>
    </header>

    <div class="bm-layout bm-layout-main">
        <section class="bm-panel">
            <div class="bm-panel-head bm-c-result">
                <span class="bm-card-icon"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></span>
                <h2>ডিপিএস খোলার ফর্ম</h2>
            </div>
            @include('adminPanel.dps.form')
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
