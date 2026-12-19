@php
    use App\Support\BnFormat;
    $bn = fn ($n) => BnFormat::digits(BnFormat::money($n));
    $lines = fn ($t) => array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $t))));
    $nCols = count($calc['cols']);
@endphp
<!doctype html>
<html lang="bn">
<head>
    @include('adminPanel.desk._print-head')
    <title>ডিপিএস/এফডিআর অফার লেটার</title>
    <style>
        .of-sheet { font-size: 15.5px; line-height: 1.55; display: flex; flex-direction: column; }
        .of-hl { display: inline-block; background: #FFF200; font-weight: 700; text-decoration: underline; padding: 0 6px; font-size: 17px; }
        .of-list { margin: 6px 0 0; padding: 0; list-style: none; }
        .of-list li { position: relative; padding-left: 24px; margin-top: 5px; text-align: justify; }
        .of-list li::before { content: ''; position: absolute; left: 4px; top: .62em; width: 8px; height: 8px; background: #1E3A8A; transform: rotate(45deg); }
        .of-table { width: 100%; border-collapse: collapse; font-size: 15.5px; }
        .of-table th, .of-table td { border: 1px solid #111; padding: 2px 10px; text-align: right; }
        .of-table th { text-align: center; background: #F1F5F9; font-weight: 700; }
        .of-table td:first-child, .of-table th:first-child { text-align: center; }
        .of-table tr.of-bold td { font-weight: 700; background: #F8FAFC; }
        .of-fdr td, .of-fdr th { text-align: center; padding: 3px 10px; }
        .of-tight td, .of-tight th { padding: 0 10px; font-size: 14px; line-height: 1.5; }
        .of-card { flex: 0 0 auto; border: 2px solid #6366F1; border-radius: 12px; overflow: hidden; margin-top: 12px; background: #fff; }
        .of-card.of-g { border-color: #10B981; } .of-card.of-r { border-color: #EF4444; }
        .of-ch { display: flex; justify-content: space-between; align-items: center; gap: 12px; color: #fff; padding: 7px 14px; background: linear-gradient(90deg, #312E81, #4338CA); }
        .of-g .of-ch { background: linear-gradient(90deg, #047857, #10B981); }
        .of-r .of-ch { background: linear-gradient(90deg, #B91C1C, #EF4444); }
        .of-ch b { font-size: 18px; line-height: 1.25; } .of-ch small { display: block; font-size: 12.5px; opacity: .9; }
        .of-badge { background: linear-gradient(180deg, #FDE68A, #FBBF24); color: #7C2D12; border-radius: 10px; padding: 3px 14px 4px; text-align: center; line-height: 1.2; box-shadow: 0 1px 0 rgba(0,0,0,.15); }
        .of-badge small { opacity: 1; font-size: 11.5px; font-weight: 600; } .of-badge strong { font-size: 20px; }
        .of-card .of-table { border: 0; }
        .of-card .of-table th, .of-card .of-table td { border: 0; border-bottom: 1px solid #64748B; border-right: 1px solid #64748B; }
        .of-card .of-table th:last-child, .of-card .of-table td:last-child { border-right: 0; }
        .of-card .of-table tbody tr:last-child td { border-bottom: 0; }
        .of-card .of-table thead th { border-bottom: 1.5px solid #334155; }
        .of-dps th { border-right-color: rgba(255,255,255,.55) !important; }
        .of-dps th { background: #3730A3; color: #fff; padding: 3px 10px; }
        .of-dps th:last-child { background: #059669; }
        .of-dps td { padding: 1px 12px; font-size: 15px; }
        .of-dps td:first-child { font-weight: 700; color: #3730A3; background: #EEF2FF; }
        .of-dps tbody tr:nth-child(even) td:not(:first-child) { background: #F8FAFF; }
        .of-dps td:last-child { font-weight: 700; color: #047857; background: #ECFDF5 !important; }
        .of-fdr.of-gt th { background: #D1FAE5; color: #065F46; }
        .of-fdr.of-gt td, .of-fdr.of-gt th { padding: 2px 10px; }
        .of-fdr.of-gt td b { color: #047857; font-size: 18px; line-height: 1.3; }
        .of-fdr.of-gt td:first-child { font-weight: 700; background: #F0FDF4; }
        .of-fdr.of-rt th { background: #FEE2E2; color: #991B1B; }
        .of-fdr.of-rt tbody tr:nth-child(even) td { background: #FEF7F7; }
        .of-fdr.of-rt td:last-child { font-weight: 700; color: #B91C1C; }
        /* সাদা-কালো ভার্সন — কালি বাঁচাতে */
        body.of-mono .of-card, body.of-mono .of-card.of-g, body.of-mono .of-card.of-r { border-color: #111; }
        body.of-mono .of-ch, body.of-mono .of-g .of-ch, body.of-mono .of-r .of-ch { background: #E5E7EB; color: #111; border-bottom: 1.5px solid #111; }
        body.of-mono .of-badge { background: #fff; color: #111; border: 1.5px solid #111; box-shadow: none; }
        body.of-mono .of-card .of-table th, body.of-mono .of-card .of-table td { border-bottom-color: #111; border-right-color: #111 !important; }
        body.of-mono .of-dps th, body.of-mono .of-dps th:last-child, body.of-mono .of-fdr.of-gt th, body.of-mono .of-fdr.of-rt th { background: #F3F4F6; color: #111; }
        body.of-mono .of-dps td, body.of-mono .of-dps td:first-child, body.of-mono .of-dps td:last-child, body.of-mono .of-fdr td, body.of-mono .of-fdr.of-gt td:first-child, body.of-mono .of-fdr.of-rt tbody tr:nth-child(even) td { background: #fff !important; color: #111; }
        body.of-mono .of-dps tbody tr:nth-child(even) td, body.of-mono .of-fdr.of-rt tbody tr:nth-child(even) td { background: #F3F4F6 !important; }
        body.of-mono .of-fdr.of-gt td b, body.of-mono .of-fdr.of-rt td:last-child, body.of-mono .of-sign .of-title { color: #111; }
        body.of-mono .of-hl { background: #E5E7EB; }
        body.of-mono .of-list li::before { background: #111; }
        body.of-mono .of-band { background: #fff; color: #111; border: 1.5px solid #111; }
        body.of-mono .of-band svg { stroke: #111; } body.of-mono .of-band small { color: #444; }
        body.of-mono .of-rule { background: #111; height: 2px; }
        .of-cap { font-size: 12.5px; color: #475569; margin-top: 4px; text-align: center; }
        .of-slogan { margin-top: auto; text-align: center; font-weight: 700; font-size: 19px; padding-top: 6px; }
        .of-sign { margin: 8px 0 0 auto; width: 300px; text-align: center; }
        .of-sign .of-gap { height: 28px; }
        .of-sign .of-line { border-top: 1.5px solid #111; padding-top: 6px; }
        .of-sign .of-name { font-weight: 700; font-size: 18px; line-height: 1.3; }
        .of-sign .of-title { font-weight: 700; color: #1E3A8A; font-size: 16px; }
        .of-sign .of-outlet { font-size: 14px; color: #333; line-height: 1.4; }
        .of-band { margin-top: 10px; background: #10273F; color: #fff; border-radius: 8px; padding: 12px 18px; display: grid; grid-template-columns: 1.05fr .85fr 1.7fr; gap: 14px; font-size: 14px; }
        .of-band div { display: flex; gap: 9px; align-items: flex-start; line-height: 1.35; }
        .of-band svg { flex: 0 0 auto; width: 18px; height: 18px; margin-top: 2px; fill: none; stroke: #5EEAD4; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
        .of-band small { display: block; color: #93C5FD; font-size: 11.5px; }
        .of-band b { font-family: Outfit, Arial, sans-serif; font-size: 13.5px; }
        .of-rule { height: 4px; border-radius: 2px; background: linear-gradient(90deg, #1E3A8A, #14B8A6, #FFF200); margin-top: 12px; }
    </style>
</head>
<body>
    <div class="fp-bar">
        <div><strong>ডিপিএস/এফডিআর অফার লেটার</strong><small>A4 · ২ পৃষ্ঠা · রেট বদলালে অঙ্ক নিজে থেকে হিসাব হয়</small></div>
        <span class="fp-spacer"></span>
        <button type="button" class="fp-btn" id="ofMono" aria-pressed="false">সাদা-কালো করুন</button>
        <button type="button" class="fp-btn fp-btn-primary" onclick="window.print()">প্রিন্ট করুন</button>
        @if($canEdit)<a class="fp-btn" href="{{ route('offerLetterRates') }}">রেট পরিবর্তন</a>@endif
        <a class="fp-btn" href="{{ route('dpsList') }}">ডিপিএস</a>
    </div>
    <div class="fp-stage" style="flex-direction:column;align-items:center;gap:24px">
        {{-- পৃষ্ঠা ১ --}}
        <div class="ds-sheet of-sheet">
            <div class="ds-head"><img src="{{ asset('public/img/forms/dbbl_color.png') }}" alt="ব্যাংকের লোগো"><div class="ds-mid"><div style="font-family:Outfit;font-weight:700;font-size:25px">{{ $texts['bank_name'] }}</div><div style="font-size:16px;font-weight:700">{{ $texts['branch_line'] }}</div><div style="font-size:14px;font-weight:600">{{ $contact }}</div></div><img class="ds-agent" src="{{ asset('public/img/forms/agent_banking.jpg') }}" alt="DBBL Agent Banking"></div>
            <div style="border-bottom:2px solid #111;margin-top:8px"></div>
            <img class="ds-wm" src="{{ asset('public/img/forms/dbbl_gray.png') }}" alt="">

            <div style="margin-top:16px;line-height:1.5">সুধী,<br>আসসালামু আলাইকুম।</div>
            <div style="margin-top:8px;text-align:justify">{{ $texts['intro'] }}</div>

            <div style="margin-top:14px"><span class="of-hl">একাউন্টের সুবিধাসমূহ:</span></div>
            <ul class="of-list">@foreach($lines($texts['benefits']) as $b)<li>{{ $b }}</li>@endforeach</ul>

            <div class="of-card">
                <div class="of-ch"><div><b>ডিপোজিট প্লাস স্কিম (DPS)</b><small>মেয়াদ শেষে প্রাপ্য টাকার পরিমাণ</small></div><div class="of-badge"><small>মুনাফার হার</small><br><strong>{{ $dpsRate }}</strong></div></div>
                <table class="of-table of-dps">
                    <thead><tr><th>মাসিক কিস্তি <small style="font-weight:400;display:block;font-size:11px">টাকা</small></th>@foreach($calc['cols'] as $c)<th>{{ BnFormat::digits($c['years']) }} বছর <small style="font-weight:400;display:block;font-size:11px">টাকা</small></th>@endforeach</tr></thead>
                    <tbody>
                    @foreach($calc['rows'] as $r)
                        <tr><td>{{ $bn($r['amount']) }}</td>@foreach($r['values'] as $v)<td>{{ $bn($v) }}</td>@endforeach</tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="of-cap">মেয়াদ শেষে প্রাপ্য মোট টাকা (জমাসহ মুনাফা) · {{ $texts['disclaimer'] }}</div>
        </div>

        {{-- পৃষ্ঠা ২ --}}
        <div class="ds-sheet of-sheet">
            <div class="ds-head"><img src="{{ asset('public/img/forms/dbbl_color.png') }}" alt="ব্যাংকের লোগো"><div class="ds-mid"><div style="font-family:Outfit;font-weight:700;font-size:20px">{{ $texts['bank_name'] }}</div><div style="font-size:14px;font-weight:600">{{ $texts['branch_line'] }}</div></div><img class="ds-agent" src="{{ asset('public/img/forms/agent_banking.jpg') }}" alt="DBBL Agent Banking"></div>
            <div style="border-bottom:2px solid #111;margin-top:8px"></div>
            <img class="ds-wm" src="{{ asset('public/img/forms/dbbl_gray.png') }}" alt="">

            <div class="of-card of-g">
                <div class="of-ch"><div><b>ফিক্সড ডিপোজিট স্কিম (FDR)</b><small>{{ $bn($calc['base']) }} টাকায় মাসিক মুনাফা</small></div></div>
                <table class="of-table of-fdr of-gt">
                    <thead><tr><th>মেয়াদ</th><th>মুনাফার হার</th><th>{{ $bn($calc['base']) }} টাকায় মাসিক মুনাফা</th></tr></thead>
                    <tbody>
                    @foreach($calc['fdr'] as $f)
                        <tr><td>{{ BnFormat::digits($f['label']) }}</td><td><b>{{ BnFormat::digits(number_format($f['rate'], 2)) }}%</b></td><td>{{ $bn($f['profit']) }} টাকা</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="of-cap">{{ $texts['disclaimer'] }}</div>

            @if(count($excise))
            <div class="of-card of-r">
                <div class="of-ch"><div><b>আবগারি শুল্ক (Excise Duty)</b><small>{{ BnFormat::digits($texts['excise_note']) }}</small></div></div>
                <table class="of-table of-fdr of-rt of-tight">
                    <thead><tr><th>বছরের যেকোনো সময় হিসাবের সর্বোচ্চ স্থিতি</th><th style="width:26%">বার্ষিক শুল্ক</th></tr></thead>
                    <tbody>@foreach($excise as [$range, $duty])<tr><td>{{ BnFormat::digits($range) }}</td><td>{{ BnFormat::digits($duty) }}</td></tr>@endforeach</tbody>
                </table>
            </div>
            @endif

            <div style="margin-top:12px"><span class="of-hl">প্রয়োজনীয় কাগজ পত্রাদি:</span></div>
            <ul class="of-list">@foreach($lines($texts['documents']) as $d)<li>{{ $d }}</li>@endforeach</ul>
            <div style="margin-top:8px;text-align:justify">{{ $texts['closing'] }}</div>

            <div class="of-sign">
                <div class="of-gap"></div>
                <div class="of-line">
                    <div class="of-name">{{ $texts['authority_name'] }}</div>
                    <div class="of-title">{{ $texts['authority_title'] }}</div>
                    <div class="of-outlet">এজেন্ট ব্যাংকিং<br>{{ $texts['branch_line'] }}</div>
                </div>
            </div>

            <div class="of-slogan">“{{ $texts['slogan'] }}”</div>
            <div class="of-rule"></div>
            <div class="of-band">
                <div><svg viewBox="0 0 24 24"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg><span><small>ঠিকানা</small>{{ $texts['address'] }}</span></div>
                <div><svg viewBox="0 0 24 24"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/></svg><span><small>হেল্প লাইন</small><b>{{ $mobile }}</b></span></div>
                <div><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg><span><small>ই-মেইল</small><b>{{ $email }}</b></span></div>
            </div>
        </div>
    </div>
    @if($auto)
        <script>window.addEventListener('load', function () { var go = function () { setTimeout(function () { window.print(); }, 150); }; if (document.fonts && document.fonts.ready) { document.fonts.ready.then(go); } else { go(); } });</script>
    @endif
    <script>
    (function () {
        var btn = document.getElementById('ofMono'), KEY = 'bm_offer_mono';
        function set(on) {
            document.body.classList.toggle('of-mono', on);
            btn.setAttribute('aria-pressed', on ? 'true' : 'false');
            btn.textContent = on ? 'রঙিন করুন' : 'সাদা-কালো করুন';
            try { localStorage.setItem(KEY, on ? '1' : '0'); } catch (e) {}
        }
        var start = {{ request()->boolean('mono') ? 'true' : 'false' }};
        try { if (localStorage.getItem(KEY) === '1') start = true; } catch (e) {}
        if ({{ request()->has('mono') ? 'true' : 'false' }}) start = {{ request()->boolean('mono') ? 'true' : 'false' }};
        set(start);
        btn.addEventListener('click', function () { set(!document.body.classList.contains('of-mono')); });
    })();
    </script>
</body>
</html>
