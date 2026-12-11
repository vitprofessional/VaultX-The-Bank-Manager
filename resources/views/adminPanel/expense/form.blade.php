@extends('adminPanel.include')
@section('calculasTitle') {{ $expense ? 'খরচ সংশোধন' : 'নতুন খরচ' }} @endsection
@section('calculasBody')
@php
    use App\Support\BnFormat;
    use App\Models\Expense;
    $isEdit = (bool) $expense;
    $v = fn ($k, $d = '') => old($k, $d);
    $catNow = (int) $v('category_id', $expense->category_id ?? 0);
    $methodNow = $v('payment_method', $expense->payment_method ?? 'cash');
    $hasReceipt = $isEdit && $expense->receipt_path && file_exists(public_path($expense->receipt_path));
@endphp

<div class="bm-page bm-c-result">
    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid {{ $isEdit ? 'fa-pen' : 'fa-plus' }}" aria-hidden="true"></i></span>
        <div class="bm-head-copy"><h1>{{ $isEdit ? 'খরচ সংশোধন' : 'নতুন খরচ' }}</h1><p>কত, কাকে ও কেন — রসিদ থাকলে ছবিসহ।</p></div>
        <div class="bm-head-actions"><a class="bm-btn bm-btn-ghost bm-btn-sm" href="{{ route('expenseList') }}"><i class="fa-solid fa-list" aria-hidden="true"></i> খরচের তালিকা</a></div>
    </header>

    @if(session()->has('success'))<div class="alert alert-success mb-0"><i class="fa-solid fa-circle-check"></i> <span>{{ session('success') }}</span></div>@endif
    @if(session()->has('error'))<div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ session('error') }}</span></div>@endif

    <div class="bm-layout bm-layout-main">
        <section class="bm-panel">
            <div class="bm-panel-head bm-c-result"><span class="bm-card-icon"><i class="fa-solid fa-receipt" aria-hidden="true"></i></span><h2>খরচের তথ্য</h2></div>
            <form class="bm-panel-body bm-form" method="POST" action="{{ route('expenseSave') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="expense_id" value="{{ $expense->id ?? '' }}">
                @if($errors->any())<div class="alert alert-danger mb-0" role="alert"><i class="fa-solid fa-circle-exclamation"></i> <span>@foreach($errors->all() as $e){{ $e }}@if(!$loop->last)<br>@endif @endforeach</span></div>@endif

                <div class="bm-form-row">
                    <div><label class="bm-label" for="expense_date">তারিখ</label><input type="date" class="form-control form-control-lg" id="expense_date" name="expense_date" value="{{ $v('expense_date', $isEdit ? $expense->expense_date->toDateString() : now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
                    <div><label class="bm-label" for="amount">পরিমাণ (টাকা)</label><input type="number" step="0.01" min="0.01" class="form-control form-control-lg bm-mono" id="amount" name="amount" value="{{ $v('amount', $isEdit ? (float) $expense->amount : '') }}" placeholder="০" inputmode="decimal" required @unless($isEdit) autofocus @endunless></div>
                </div>

                <fieldset class="bm-choice-group">
                    <legend class="bm-label">খাত</legend>
                    <div class="bm-cat-chips">
                        @foreach($categories as $c)
                            <span class="bm-cat-chip bm-c-{{ \App\Models\ExpenseCategory::palette($c->name) }}"><input type="radio" name="category_id" id="cat-{{ $c->id }}" value="{{ $c->id }}" @checked($catNow === (int) $c->id) required><label for="cat-{{ $c->id }}">{{ $c->name }}</label></span>
                        @endforeach
                        <a href="{{ route('expenseCategories') }}" class="bm-cat-add"><i class="fa-solid fa-plus" aria-hidden="true"></i> নতুন খাত</a>
                    </div>
                </fieldset>

                <div class="bm-form-row">
                    <div><label class="bm-label" for="payee">কাকে দেওয়া হলো (প্রাপক)</label><input type="text" class="form-control form-control-lg" id="payee" name="payee" value="{{ $v('payee', $expense->payee ?? '') }}" maxlength="255" placeholder="দোকান বা ব্যক্তির নাম"></div>
                    <div><label class="bm-label" for="voucher_no">ভাউচার / রসিদ নম্বর <small>ঐচ্ছিক</small></label><input type="text" class="form-control form-control-lg bm-mono" id="voucher_no" name="voucher_no" value="{{ $v('voucher_no', $expense->voucher_no ?? '') }}" maxlength="60"></div>
                </div>

                <fieldset class="bm-choice-group">
                    <legend class="bm-label">পেমেন্ট পদ্ধতি</legend>
                    <div class="bm-choice-grid bm-choice-grid-2">
                        <div class="bm-choice bm-c-result"><input type="radio" name="payment_method" id="pm-cash" value="cash" @checked($methodNow === 'cash')><label for="pm-cash"><span class="bm-choice-icon"><i class="fa-solid fa-wallet" aria-hidden="true"></i></span><span><strong>ক্যাশ</strong></span></label></div>
                        <div class="bm-choice bm-c-result"><input type="radio" name="payment_method" id="pm-mobile" value="mobile" @checked($methodNow === 'mobile')><label for="pm-mobile"><span class="bm-choice-icon"><i class="fa-solid fa-mobile-screen" aria-hidden="true"></i></span><span><strong>মোবাইল ব্যাংকিং</strong></span></label></div>
                    </div>
                </fieldset>

                <div>
                    <label class="bm-label" for="receipt">রসিদের ছবি <small>ঐচ্ছিক</small></label>
                    @if($hasReceipt)
                        <div class="bm-receipt-now"><a href="{{ asset('public/' . $expense->receipt_path) }}" target="_blank" rel="noopener"><img src="{{ asset('public/' . $expense->receipt_path) }}" alt="বর্তমান রসিদ" height="90"></a>
                            <label class="bm-toggle"><input type="checkbox" name="remove_receipt" value="1"><span><strong>রসিদ সরিয়ে দিন</strong><small>নতুন ছবি দিলে আগেরটি নিজে থেকে বদলে যাবে</small></span></label></div>
                    @endif
                    <input type="file" class="form-control" id="receipt" name="receipt" accept="image/jpeg,image/png,image/webp" capture="environment">
                    <div class="bm-help">JPG, PNG বা WEBP · সর্বোচ্চ ৩ MB · ফোন থেকে সরাসরি ছবি তোলা যাবে।</div>
                </div>

                <div><label class="bm-label" for="note">বিবরণ <small>ঐচ্ছিক</small></label><textarea class="form-control" id="note" name="note" rows="2" maxlength="1000" placeholder="কিছু লেখার থাকলে">{{ $v('note', $expense->note ?? '') }}</textarea></div>

                <div class="bm-form-actions">
                    <button type="submit" class="bm-btn bm-btn-primary"><i class="fa-solid fa-check" aria-hidden="true"></i> সংরক্ষণ করুন</button>
                    @unless($isEdit)<button type="submit" name="then" value="again" class="bm-btn bm-btn-ghost"><i class="fa-solid fa-plus" aria-hidden="true"></i> সংরক্ষণ করে আরেকটি</button>@endunless
                    <a href="{{ route('expenseList') }}" class="bm-btn bm-btn-ghost"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> বাতিল</a>
                </div>
            </form>
        </section>

        <div class="bm-stack">
            <section class="bm-panel">
                <div class="bm-panel-head bm-c-result"><span class="bm-card-icon"><i class="fa-solid fa-chart-column" aria-hidden="true"></i></span><h2>আজ এ পর্যন্ত</h2></div>
                <div class="bm-panel-body"><div class="bm-kpi-value">{{ BnFormat::taka($todayTotal) }}</div><div class="bm-help">আজকের মোট খরচ (সব খাত)</div></div>
            </section>
            <section class="bm-panel">
                <div class="bm-panel-head bm-c-warn"><span class="bm-card-icon"><i class="fa-solid fa-lightbulb" aria-hidden="true"></i></span><h2>মনে রাখুন</h2></div>
                <div class="bm-panel-body"><ul class="bm-rules"><li>এই খরচ দিনের ক্যাশে বা ক্লোজিং-এ ধরা হবে না।</li><li>দিন ক্লোজ হলেও খরচ যোগ বা সংশোধন করা যাবে — প্রতিটি বদল অডিট লগে ওঠে।</li><li>রসিদ থাকলে ছবি তুলে রাখুন, পরে প্রমাণ হিসেবে কাজে লাগবে।</li></ul></div>
            </section>
        </div>
    </div>
</div>
@endsection
