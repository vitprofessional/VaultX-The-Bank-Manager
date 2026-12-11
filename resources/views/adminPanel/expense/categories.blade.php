@extends('adminPanel.include')
@section('calculasTitle') খরচের খাত @endsection
@section('calculasBody')
@php use App\Support\BnFormat; @endphp
<div class="bm-page bm-c-result">
    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid fa-tags" aria-hidden="true"></i></span>
        <div class="bm-head-copy"><h1>খরচের খাত</h1><p>খরচ কোন ধরনের তার তালিকা — নিজের মতো যোগ করুন।</p></div>
        <div class="bm-head-actions"><a class="bm-btn bm-btn-ghost bm-btn-sm" href="{{ route('expenseList') }}"><i class="fa-solid fa-list" aria-hidden="true"></i> খরচের তালিকা</a></div>
    </header>
    @if(session()->has('success'))<div class="alert alert-success mb-0"><i class="fa-solid fa-circle-check"></i> <span>{{ session('success') }}</span></div>@endif
    @if(session()->has('error'))<div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ session('error') }}</span></div>@endif
    @if($errors->any())<div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ $errors->first() }}</span></div>@endif

    <div class="bm-layout bm-layout-users">
        <section class="bm-panel">
            <div class="bm-panel-head bm-c-result"><span class="bm-card-icon"><i class="fa-solid fa-tag" aria-hidden="true"></i></span><h2>সব খাত</h2></div>
            <div class="bm-panel-body"><div class="bm-table-wrap">
                <table class="bm-table">
                    <thead><tr><th scope="col">খাত</th><th scope="col">এই মাসে</th><th scope="col">অবস্থা</th><th scope="col" class="bm-actions"><span class="visually-hidden">কাজ</span></th></tr></thead>
                    <tbody>
                    @foreach($categories as $c)
                        <tr>
                            <td>
                                <form method="POST" action="{{ route('expenseCategorySave') }}" class="bm-inline-edit">@csrf<input type="hidden" name="category_id" value="{{ $c->id }}">
                                    <span class="bm-tag bm-c-{{ \App\Models\ExpenseCategory::palette($c->name) }}">{{ $c->name }}</span>
                                    <details class="bm-rename"><summary class="bm-icon-btn" aria-label="{{ $c->name }} — নাম বদলান" title="নাম বদলান"><i class="fa-solid fa-pen" aria-hidden="true"></i></summary>
                                        <div class="bm-rename-box"><input type="text" name="name" value="{{ $c->name }}" maxlength="80" class="form-control" aria-label="নতুন নাম" required><button type="submit" class="bm-btn bm-btn-primary bm-btn-sm">সংরক্ষণ</button></div></details>
                                </form>
                            </td>
                            <td>{{ BnFormat::digits($usage[$c->id] ?? 0) }}টি</td>
                            <td>@if($c->is_active)<span class="bm-tag bm-c-finance">চালু</span>@else<span class="bm-tag bm-c-system">বন্ধ</span>@endif</td>
                            <td class="bm-actions">
                                @if($c->is_system)<small class="text-muted">স্থায়ী খাত</small>
                                @else<form method="POST" action="{{ route('expenseCategoryToggle', ['id' => $c->id]) }}" class="d-inline">@csrf<button type="submit" class="bm-icon-btn {{ $c->is_active ? 'bm-icon-btn-danger' : '' }}" aria-label="{{ $c->name }} — {{ $c->is_active ? 'বন্ধ করুন' : 'চালু করুন' }}" title="{{ $c->is_active ? 'বন্ধ করুন' : 'চালু করুন' }}"><i class="fa-solid {{ $c->is_active ? 'fa-ban' : 'fa-circle-check' }}" aria-hidden="true"></i></button></form>@endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div></div>
        </section>
        <section class="bm-panel">
            <div class="bm-panel-head bm-c-result"><span class="bm-card-icon"><i class="fa-solid fa-plus" aria-hidden="true"></i></span><h2>নতুন খাত</h2></div>
            <form class="bm-panel-body bm-form" method="POST" action="{{ route('expenseCategorySave') }}">@csrf
                <div><label class="bm-label" for="cname">নতুন খাতের নাম</label><input type="text" id="cname" name="name" class="form-control form-control-lg" maxlength="80" placeholder="যেমন পানি বিল" required></div>
                <div><button type="submit" class="bm-btn bm-btn-primary"><i class="fa-solid fa-plus" aria-hidden="true"></i> খাত যোগ করুন</button></div>
                <p class="bm-help">খাত মোছা যায় না — বন্ধ করলে নতুন এন্ট্রিতে দেখা যাবে না, কিন্তু পুরোনো খরচ ও রিপোর্টে থেকে যাবে। "বেতন" ও "অন্যান্য" স্থায়ী, এগুলো বন্ধ করা যায় না।</p>
            </form>
        </section>
    </div>
</div>
@endsection
