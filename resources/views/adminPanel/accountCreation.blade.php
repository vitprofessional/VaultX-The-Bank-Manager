@extends('adminPanel.include')
@section('calculasTitle') নতুন অ্যাকাউন্ট @endsection
@section('calculasBody')
<div class="bm-page bm-c-teacher">
    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid fa-user-plus" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>নতুন অ্যাকাউন্ট</h1>
            <p>কাস্টমারের অ্যাকাউন্টের তথ্য সংরক্ষণ করুন। সংরক্ষণের পর সরাসরি অ্যাকাউন্ট কার্ড প্রিন্ট করা যাবে।</p>
        </div>
        <div class="bm-head-actions">
            <a href="{{ route('acList') }}" class="bm-btn bm-btn-ghost bm-btn-sm"><i class="fa-solid fa-address-book" aria-hidden="true"></i> অ্যাকাউন্ট তালিকা</a>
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
            <div class="bm-panel-head bm-c-teacher">
                <span class="bm-card-icon"><i class="fa-solid fa-id-card" aria-hidden="true"></i></span>
                <h2>অ্যাকাউন্টের তথ্য</h2>
            </div>
            @include('adminPanel.partials.account-form')
        </section>

        <aside class="bm-panel">
            <div class="bm-panel-head bm-c-student">
                <span class="bm-card-icon"><i class="fa-solid fa-lightbulb" aria-hidden="true"></i></span>
                <h2>খেয়াল রাখুন</h2>
            </div>
            <div class="bm-panel-body">
                <ul class="bm-tips">
                    <li><i class="fa-solid fa-id-card" aria-hidden="true"></i><span>নাম NID কার্ড অনুযায়ী হুবহু লিখুন — কার্ডে এই নামই ছাপা হবে।</span></li>
                    <li><i class="fa-solid fa-hashtag" aria-hidden="true"></i><span>ব্যাংকের অ্যাকাউন্ট নম্বর সাধারণত ১৩ সংখ্যার। একই নম্বর দুইবার দেওয়া যাবে না।</span></li>
                    <li><i class="fa-solid fa-mobile-screen" aria-hidden="true"></i><span>কাস্টমারের নিজের সচল মোবাইল নম্বর দিন — SMS ও যোগাযোগের জন্য।</span></li>
                    <li><i class="fa-solid fa-fingerprint" aria-hidden="true"></i><span>বায়োমেট্রিকে যে আঙুলের ছাপ নেওয়া হয়েছে সেটা বাছাই করুন, যাতে পরে লেনদেনের সময় একই আঙুল দেওয়া যায়।</span></li>
                    <li><i class="fa-solid fa-print" aria-hidden="true"></i><span>সংরক্ষণের পর অ্যাকাউন্ট কার্ড পেজ খুলবে, সেখান থেকে কাস্টমারকে কার্ড প্রিন্ট করে দিন।</span></li>
                </ul>
            </div>
        </aside>
    </div>
</div>
@endsection
