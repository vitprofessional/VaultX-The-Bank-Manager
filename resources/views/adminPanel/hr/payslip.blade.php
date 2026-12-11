@php
    use App\Support\BnFormat as B;
    $fx = fn ($v) => B::digits(number_format((float) $v, 2));
    $statusLabel = ['paid' => 'পরিশোধিত', 'pending' => 'বাকি', 'hold' => 'স্থগিত'][$p->payment_status] ?? $p->payment_status;
    $waived = ($p->attendance_cut_mode ?? '') === 'waive';
    $cutLabel = 'হাজিরার কাটা';
    if ($waived) { $cutLabel .= ' (মাফ)'; }
    elseif ((int) $p->absent_days > 0 || (int) $p->late_days > 0 || (int) $p->leave_days > 0) {
        $bits = [];
        if ((int) $p->absent_days) $bits[] = 'অনুপস্থিত ' . B::digits($p->absent_days) . ' দিন';
        if ((int) $p->late_days) $bits[] = 'দেরি ' . B::digits($p->late_days) . ' দিন';
        if ((int) $p->leave_days) $bits[] = 'ছুটি ' . B::digits($p->leave_days) . ' দিন';
        $cutLabel .= ' (' . implode(', ', $bits) . ')';
    }
@endphp
<!doctype html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>বেতন স্লিপ — {{ $e->full_name ?? '' }} — {{ $monthLabel }}</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;700;800&family=Hind+Siliguri:wght@400;500;600;700&display=swap">
    <style>
        @page { size: A5 portrait; margin: 8mm; }
        * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        html, body { margin: 0; padding: 0; }
        body { background: #CBD5E1; font-family: 'Hind Siliguri', Arial, sans-serif; color: #0F172A; }
        .pb-bar { position: sticky; top: 0; z-index: 5; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; padding: 12px 20px; background: #10273F; color: #fff; }
        .pb-bar strong { font-size: 16px; } .pb-bar small { display: block; color: #CBD5E1; font-size: 13px; }
        .pb-sp { flex: 1 1 auto; }
        .pb-btn { display: inline-flex; align-items: center; min-height: 44px; padding: 0 18px; border-radius: 10px; border: 1px solid #2D4B6E; background: transparent; color: #fff; font: inherit; font-weight: 600; text-decoration: none; cursor: pointer; }
        .pb-btn-primary { background: #14B8A6; border-color: #14B8A6; color: #052E2B; font-weight: 700; }
        .stage { padding: 24px; display: flex; justify-content: center; }
        .slip { width: 520px; background: #fff; box-shadow: 0 8px 24px rgba(15,23,42,.18); font-size: 12.5px; }
        .sl-head { display: flex; align-items: center; gap: 12px; padding: 16px 20px 12px; }
        .sl-head img { height: 34px; } .sl-head img.sq { border-radius: 4px; }
        .sl-head .t { flex: 1 1 auto; }
        .sl-head .t b { display: block; font-family: Outfit; font-weight: 800; font-size: 15px; color: #0B3B8C; }
        .sl-head .t span { font-size: 12px; color: #475569; }
        .tri { height: 5px; background: linear-gradient(90deg, #1E4FA8 0 33.3%, #E2231A 33.3% 66.6%, #0A9548 66.6%); }
        .sl-title { display: flex; justify-content: space-between; align-items: baseline; padding: 14px 20px 4px; }
        .sl-title h3 { margin: 0; font-size: 18px; } .sl-title span { font-weight: 700; }
        .sl-info { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 4px 16px; padding: 6px 20px 12px; }
        .sl-info b.code { font-family: Outfit; }
        .sl-att { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 6px; padding: 0 20px 12px; }
        .sl-att div { border: 1px solid #E2E8F0; border-radius: 8px; padding: 6px; text-align: center; }
        .sl-att b { display: block; font-size: 15px; }
        .sl-tab-wrap { padding: 0 20px; }
        table { width: 100%; border-collapse: collapse; border: 1px solid #E2E8F0; }
        th, td { padding: 6px 8px; border-bottom: 1px solid #E2E8F0; }
        th { text-align: left; } td.r, th.r { text-align: right; } .bl { border-left: 1px solid #E2E8F0; }
        thead th.g { background: #F0FDF4; color: #15803D; } thead th.d { background: #FEF2F2; color: #B91C1C; }
        tfoot th, tfoot td { background: #F8FAFC; font-weight: 700; border-bottom: 0; border-top: 2px solid #E2E8F0; }
        .net { margin: 12px 20px 0; background: #0F172A; color: #fff; border-radius: 10px; padding: 10px 14px; display: flex; justify-content: space-between; align-items: center; }
        .net b { font-size: 20px; }
        .words { padding: 6px 20px 0; color: #475569; }
        .note { padding: 6px 20px 0; color: #475569; }
        .sign { display: flex; justify-content: space-between; padding: 40px 20px 18px; color: #475569; }
        .sign span { border-top: 1px solid #94A3B8; padding-top: 4px; min-width: 120px; text-align: center; }
        @media print {
            body { background: #fff; } .pb-bar { display: none !important; }
            .stage { padding: 0; display: block; } .slip { box-shadow: none; width: 100%; }
        }
    </style>
</head>
<body>
    <div class="pb-bar">
        <div><strong>বেতন স্লিপ</strong><small>{{ $e->full_name ?? '' }} · {{ $monthLabel }} · A5</small></div>
        <span class="pb-sp"></span>
        <button type="button" class="pb-btn pb-btn-primary" onclick="window.print()">প্রিন্ট করুন</button>
        <a class="pb-btn" href="{{ route('hrPayroll', ['month' => $p->payroll_month]) }}">মাসিক বেতন</a>
    </div>
    <div class="stage">
        <div class="slip">
            <div class="sl-head">
                <img src="{{ asset('public/img/forms/dbbl_color.png') }}" alt="">
                <div class="t"><b>Dutch-Bangla Bank PLC</b><span>{{ $outletLine }}</span></div>
                <img class="sq" src="{{ asset('public/img/forms/agent_banking.jpg') }}" alt="">
            </div>
            <div class="tri"></div>
            <div class="sl-title"><h3>বেতন স্লিপ</h3><span>{{ $monthLabel }}</span></div>
            <div class="sl-info">
                <span>নাম: <b>{{ $e->full_name }}</b></span>
                <span>কোড: <b class="code">{{ $e->employee_code }}</b></span>
                <span>পদ: <b>{{ $e->designation ?: '—' }}</b></span>
                <span>বিভাগ: <b>{{ $e->department ?: '—' }}</b></span>
                <span>দেওয়ার তারিখ: <b>{{ $p->payment_date ? B::digits(\Carbon\Carbon::parse($p->payment_date)->format('d/m/Y')) : '—' }}</b></span>
                <span>অবস্থা: <b>{{ $statusLabel }}</b></span>
            </div>
            <div class="sl-att">
                <div><b>{{ B::digits((int) $p->present_days) }}</b>উপস্থিত</div>
                <div><b>{{ B::digits((int) $p->late_days) }}</b>দেরি</div>
                <div><b>{{ B::digits((int) $p->absent_days) }}</b>অনুপস্থিত</div>
                <div><b>{{ B::digits((int) $p->leave_days) }}</b>ছুটি</div>
            </div>
            <div class="sl-tab-wrap">
                <table>
                    <thead><tr><th class="g" style="width:32%">আয়</th><th class="g r" style="width:18%">টাকা</th><th class="d bl" style="width:32%">কাটা</th><th class="d r" style="width:18%">টাকা</th></tr></thead>
                    <tbody>
                        <tr><td>মূল বেতন</td><td class="r">{{ $fx($p->basic_salary) }}</td><td class="bl">{{ $cutLabel }}</td><td class="r">{{ $fx($p->attendance_deduction) }}</td></tr>
                        <tr><td>নির্দিষ্ট ভাতা</td><td class="r">{{ $fx($p->allowance) }}</td><td class="bl">অগ্রিম / ঋণ ফেরত</td><td class="r">{{ $fx($p->loan) }}</td></tr>
                        <tr><td>বোনাস / ওভারটাইম</td><td class="r">{{ $fx($p->bonus) }}</td><td class="bl">অন্যান্য কাটা</td><td class="r">{{ $fx($p->other_deduction) }}</td></tr>
                    </tbody>
                    <tfoot><tr><th>মোট আয়</th><td class="r">{{ $fx($income) }}</td><th class="bl">মোট কাটা</th><td class="r">{{ $fx($cut) }}</td></tr></tfoot>
                </table>
            </div>
            <div class="net"><span>নিট বেতন</span><b>৳ {{ $fx($p->net_salary) }}</b></div>
            <div class="words">কথায়: {{ $words }}</div>
            @if(!empty($p->note))<div class="note">নোট: {{ $p->note }}</div>@endif
            <div class="sign"><span>কর্মীর সই</span><span>অনুমোদনকারী</span></div>
        </div>
    </div>
</body>
</html>
