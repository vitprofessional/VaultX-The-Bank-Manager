@extends('adminPanel.include')
@section('calculasTitle') অ্যাডমিন ইউজার @endsection
@section('calculasBody')
@php
    use App\Support\BnFormat;
    use App\Http\Controllers\AdminUserController as AU;
    $bn = fn ($v) => BnFormat::digits($v);
    $roleName = fn ($t) => AU::ROLES[(int) $t][0] ?? '—';
    $rolePal = [1 => 'teacher', 2 => 'academic', 3 => 'website', 4 => 'warn'];
    $when = function ($dt) use ($bn) {
        if (!$dt) return 'এখনো না';
        $time = $bn($dt->format('h:i')) . ' ' . $dt->format('A');
        if ($dt->isToday()) return 'আজ ' . $time;
        if ($dt->isYesterday()) return 'গতকাল ' . $time;
        return BnFormat::dayMonth($dt);
    };
    $active = $users->filter(fn ($u) => $u->isActive());
    $todayLogins = $users->filter(fn ($u) => $u->last_login_at && $u->last_login_at->isToday());
    $newPass = session('new_password');
@endphp

<div class="bm-page bm-c-academic">
    <header class="bm-page-head">
        <span class="bm-head-icon"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></span>
        <div class="bm-head-copy">
            <h1>অ্যাডমিন ইউজার</h1>
            <p>যারা এই সফটওয়্যারে লগইন করে হিসাব চালান — তাঁদের ভূমিকা, অবস্থা ও পাসওয়ার্ড।</p>
        </div>
        @if($canCreate)
            <div class="bm-head-actions">
                <a class="bm-btn bm-btn-primary bm-btn-sm" href="{{ route('employeeCreateForm') }}"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> নতুন ইউজার</a>
            </div>
        @endif
    </header>

    @if(session()->has('success'))
        <div class="alert alert-success mb-0"><i class="fa-solid fa-circle-check"></i> <span>{{ session('success') }}</span></div>
    @endif
    @if(session()->has('error'))
        <div class="alert alert-danger mb-0"><i class="fa-solid fa-circle-exclamation"></i> <span>{{ session('error') }}</span></div>
    @endif
    @if($newPass)
        <div class="bm-banner bm-c-warn bm-banner-flex" role="status">
            <i class="fa-solid fa-key" aria-hidden="true"></i>
            <div class="bm-banner-text">
                <strong>{{ $newPass['name'] }}-এর নতুন পাসওয়ার্ড</strong>
                লগইন আইডি <b class="bm-mono">{{ $newPass['login'] }}</b> · পাসওয়ার্ড <b class="bm-mono bm-new-pass" id="newPass">{{ $newPass['password'] }}</b>
                <div class="bm-help">এটা এখন একবারই দেখানো হচ্ছে। ইউজারকে দিয়ে দিন, পরে বদলে নিতে বলুন।</div>
            </div>
            <div class="bm-banner-actions"><button type="button" class="bm-btn bm-btn-ghost bm-btn-sm" data-copy="#newPass"><i class="fa-solid fa-copy" aria-hidden="true"></i> কপি</button></div>
        </div>
    @endif

    <div class="bm-kpis">
        <div class="bm-kpi bm-c-academic"><span class="bm-kpi-icon"><i class="fa-solid fa-users" aria-hidden="true"></i></span><div class="bm-kpi-body"><span class="bm-kpi-label">মোট ইউজার</span><span class="bm-kpi-value">{{ $bn($users->count()) }} জন</span><span class="bm-kpi-hint">অ্যাডমিন, ম্যানেজার, ক্যাশিয়ার</span></div></div>
        <div class="bm-kpi bm-c-finance"><span class="bm-kpi-icon"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></span><div class="bm-kpi-body"><span class="bm-kpi-label">সক্রিয়</span><span class="bm-kpi-value">{{ $bn($active->count()) }} জন</span><span class="bm-kpi-hint">লগইন করতে পারেন</span></div></div>
        <div class="bm-kpi bm-c-system"><span class="bm-kpi-icon"><i class="fa-solid fa-ban" aria-hidden="true"></i></span><div class="bm-kpi-body"><span class="bm-kpi-label">নিষ্ক্রিয়</span><span class="bm-kpi-value">{{ $bn($users->count() - $active->count()) }} জন</span><span class="bm-kpi-hint">লগইন বন্ধ</span></div></div>
        <div class="bm-kpi bm-c-website"><span class="bm-kpi-icon"><i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i></span><div class="bm-kpi-body"><span class="bm-kpi-label">আজ লগইন করেছেন</span><span class="bm-kpi-value">{{ $bn($todayLogins->count()) }} জন</span><span class="bm-kpi-hint">{{ $todayLogins->isNotEmpty() ? 'সর্বশেষ ' . $when($todayLogins->max('last_login_at')) : 'এখনো কেউ না' }}</span></div></div>
    </div>

    <div class="bm-stack">
        <section class="bm-panel">
            <div class="bm-panel-head bm-c-academic">
                <span class="bm-card-icon"><i class="fa-solid fa-list" aria-hidden="true"></i></span>
                <h2>সব ইউজার</h2>
            </div>
            <div class="bm-panel-body">
                @if($users->isEmpty())
                    <div class="bm-empty-state"><i class="fa-solid fa-users" aria-hidden="true"></i> আপনার তৈরি করা কোনো ইউজার এখনো নেই।</div>
                @else
                    <div class="bm-table-wrap">
                        <table class="bm-table">
                            <thead><tr>
                                <th scope="col">ইউজার</th><th scope="col">ভূমিকা</th><th scope="col">মোবাইল</th><th scope="col">শেষ লগইন</th><th scope="col">অবস্থা</th><th scope="col">তৈরি করেছেন</th>
                                <th scope="col" class="bm-actions"><span class="visually-hidden">কাজ</span></th>
                            </tr></thead>
                            <tbody>
                            @foreach($users as $u)
                                @php $isMe = (int) $u->id === (int) $me->id; $canManage = \App\Support\CurrentEmployee::canManageEmployee($u); @endphp
                                <tr>
                                    <td><div class="bm-person"><span class="bm-avatar bm-c-academic" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($u->name), 0, 1)) }}</span><span><strong>{{ $u->name }}@if($isMe) <span class="bm-tag bm-c-system">আপনি</span>@endif</strong><small class="bm-mono">{{ $u->employeeId }}</small></span></div></td>
                                    <td><span class="bm-tag bm-c-{{ $rolePal[(int) $u->profileType] ?? 'system' }}">{{ $roleName($u->profileType) }}</span></td>
                                    <td>@if($u->mobile)<span class="bm-mono">{{ $u->mobile }}</span>@else — @endif</td>
                                    <td>{{ $when($u->last_login_at) }}</td>
                                    <td>@if($u->isActive())<span class="bm-tag bm-c-finance">সক্রিয়</span>@else<span class="bm-tag bm-c-system">নিষ্ক্রিয়</span>@endif</td>
                                    <td>{{ $creators[$u->creator] ?? '—' }}</td>
                                    <td class="bm-actions">
                                        @if($canManage)
                                            <a href="{{ route('editEmployee', ['id' => $u->id]) }}" class="bm-icon-btn" aria-label="{{ $u->name }} — পরিবর্তন" title="পরিবর্তন"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
                                            <form method="POST" action="{{ route('employeeResetPass', ['id' => $u->id]) }}" class="d-inline" onsubmit="return confirm('{{ $u->name }}-এর জন্য নতুন পাসওয়ার্ড তৈরি হবে এবং তাঁর খোলা সেশন বন্ধ হবে। চালিয়ে যাবেন?')">@csrf
                                                <button type="submit" class="bm-icon-btn" aria-label="{{ $u->name }} — নতুন পাসওয়ার্ড" title="নতুন পাসওয়ার্ড"><i class="fa-solid fa-key" aria-hidden="true"></i></button></form>
                                            <form method="POST" action="{{ route('employeeToggle', ['id' => $u->id]) }}" class="d-inline" @if($u->isActive()) onsubmit="return confirm('{{ $u->name }} নিষ্ক্রিয় হলে আর লগইন করতে পারবেন না। চালিয়ে যাবেন?')" @endif>@csrf
                                                <button type="submit" class="bm-icon-btn {{ $u->isActive() ? 'bm-icon-btn-danger' : '' }}" aria-label="{{ $u->name }} — {{ $u->isActive() ? 'নিষ্ক্রিয় করুন' : 'সক্রিয় করুন' }}" title="{{ $u->isActive() ? 'নিষ্ক্রিয় করুন' : 'সক্রিয় করুন' }}"><i class="fa-solid {{ $u->isActive() ? 'fa-ban' : 'fa-circle-check' }}" aria-hidden="true"></i></button></form>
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

        <div class="bm-layout bm-layout-wide2">
            <section class="bm-panel">
                <div class="bm-panel-head bm-c-academic"><span class="bm-card-icon"><i class="fa-solid fa-user-shield" aria-hidden="true"></i></span><h2>কে কী দেখতে পারেন</h2></div>
                <div class="bm-panel-body">
                    <div class="bm-table-wrap">
                        <table class="bm-table bm-matrix">
                            <thead><tr><th scope="col">মেনু</th><th scope="col">Super</th><th scope="col">General</th><th scope="col">Manager</th><th scope="col">Cashier</th></tr></thead>
                            <tbody>
                            @foreach($matrix as $row)
                                <tr><th scope="row">{{ $row['label'] }}</th>@foreach([1,2,3,4] as $r)<td>@if(in_array($r, $row['roles'], true))<i class="fa-solid fa-check bm-text-credit" aria-label="পারেন"></i>@else<span class="visually-hidden">পারেন না</span><span aria-hidden="true" class="text-muted">—</span>@endif</td>@endforeach</tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="bm-help">ইউজার তৈরি: সুপার অ্যাডমিন যেকোনো ভূমিকা, জেনারেল অ্যাডমিন ম্যানেজার/ক্যাশিয়ার, ম্যানেজার শুধু ক্যাশিয়ার। সুপার অ্যাডমিন বাদে প্রত্যেকে শুধু নিজের তৈরি করা ইউজার পরিচালনা করেন।</p>
                </div>
            </section>
            <section class="bm-panel">
                <div class="bm-panel-head bm-c-warn"><span class="bm-card-icon"><i class="fa-solid fa-lock" aria-hidden="true"></i></span><h2>নিয়ম</h2></div>
                <div class="bm-panel-body">
                    <ul class="bm-rules">
                        <li>শেষ সক্রিয় সুপার অ্যাডমিনকে নিষ্ক্রিয় করা বা তাঁর ভূমিকা বদলানো যায় না।</li>
                        <li>নিজের অ্যাকাউন্ট নিজে নিষ্ক্রিয় করা যায় না।</li>
                        <li>ইউজার মোছা হয় না — নিষ্ক্রিয় করলে লগইন বন্ধ, কিন্তু আগের সব রেকর্ড থাকে।</li>
                        <li>নিষ্ক্রিয় বা পাসওয়ার্ড রিসেট হলে তাঁর খোলা সেশন সাথে সাথে বন্ধ হয়।</li>
                        <li>প্রতিটি তৈরি, বদল ও রিসেট অডিট লগে ওঠে।</li>
                    </ul>
                </div>
            </section>
        </div>
    </div>
</div>
<script>
document.querySelectorAll('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
        var el = document.querySelector(b.dataset.copy);
        if (!el) return;
        var done = function () { b.innerHTML = '<i class="fa-solid fa-check" aria-hidden="true"></i> কপি হয়েছে'; };
        if (navigator.clipboard) { navigator.clipboard.writeText(el.textContent.trim()).then(done); }
        else { var r = document.createRange(); r.selectNodeContents(el); var s = getSelection(); s.removeAllRanges(); s.addRange(r); document.execCommand('copy'); done(); }
    });
});
</script>
@endsection
