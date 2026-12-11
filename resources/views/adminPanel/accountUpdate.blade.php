@extends('adminPanel.include')
@section('calculasTitle') অ্যাকাউন্ট পরিবর্তন @endsection
@section('calculasBody')
<div class="bm-page bm-c-academic">
    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid fa-user-pen" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>অ্যাকাউন্ট পরিবর্তন</h1>
            <p>{{ $data->acName }} — <span class="bm-mono">{{ $data->acNumber }}</span></p>
        </div>
        <div class="bm-head-actions">
            <a href="{{ route('acView', ['id' => $data->id]) }}" class="bm-btn bm-btn-ghost bm-btn-sm"><i class="fa-solid fa-id-card" aria-hidden="true"></i> অ্যাকাউন্ট কার্ড</a>
            <a href="{{ route('acList') }}" class="bm-btn bm-btn-ghost bm-btn-sm"><i class="fa-solid fa-address-book" aria-hidden="true"></i> তালিকা</a>
        </div>
    </header>

    @if(session()->has('success'))
        <div class="alert alert-success mb-0"><i class="fa-solid fa-circle-check"></i> <span>{{ session()->get('success') }}</span></div>
    @endif
    @if(session()->has('error'))
        <div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ session()->get('error') }}</span></div>
    @endif

    <div class="bm-layout bm-layout-main">
        <section class="bm-panel">
            <div class="bm-panel-head bm-c-academic">
                <span class="bm-card-icon"><i class="fa-solid fa-pen" aria-hidden="true"></i></span>
                <h2>অ্যাকাউন্টের তথ্য</h2>
            </div>
            @include('adminPanel.partials.account-form', ['account' => $data])
        </section>

        <aside class="bm-panel">
            <div class="bm-panel-head bm-c-system">
                <span class="bm-card-icon"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></span>
                <h2>রেকর্ডের তথ্য</h2>
            </div>
            <div class="bm-panel-body">
                @php $opener = \App\Models\BankEmployee::find($data->employee_id); @endphp
                <dl class="bm-dl">
                    <dt>খুলেছেন</dt><dd>{{ $opener->name ?? '—' }}</dd>
                    <dt>খোলার তারিখ</dt><dd>{{ $data->created_at ? \App\Support\BnFormat::date($data->created_at) : '—' }}</dd>
                    <dt>সর্বশেষ পরিবর্তন</dt><dd>{{ $data->updated_at ? \App\Support\BnFormat::date($data->updated_at) . ' ' . $data->updated_at->format('h:i A') : '—' }}</dd>
                </dl>
                <p class="bm-help mb-0">প্রতিটি পরিবর্তন অডিট লগে আগের ও নতুন তথ্যসহ রেকর্ড হয়।</p>
            </div>
        </aside>
    </div>
</div>
@endsection
