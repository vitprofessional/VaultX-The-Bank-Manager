@php
    use App\Support\BnFormat;
    $bn = fn ($x) => BnFormat::digits($x);
    $tk = fn ($x) => BnFormat::taka($x);
    $monthDate = \Carbon\Carbon::createFromFormat('Y-m', $month);
    $val = fn ($r, $k) => $r['live'][$k] ?? $r['p']->{$k};
    $cfg = \App\Models\ServerConfig::first();
    $statusMap = ['paid' => 'পরিশোধিত', 'pending' => 'বাকি', 'hold' => 'স্থগিত'];
@endphp
<!doctype html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>বেতন শিট — {{ BnFormat::monthYear($monthDate) }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Hind Siliguri', 'Noto Sans Bengali', Arial, sans-serif; color: #0f172a; font-size: 13px; background: #fff; }
        .bar { display: flex; gap: 10px; align-items: center; padding: 10px 16px; background: #0F2A43; color: #fff; }
        .bar button, .bar a { background: #fff; color: #0F2A43; border: 0; border-radius: 8px; padding: 8px 14px; font: inherit; font-weight: 700; cursor: pointer; text-decoration: none; }
        .sheet { padding: 18px 22px; }
        h1 { margin: 0; font-size: 20px; } .sub { color: #475569; margin: 2px 0 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #94A3B8; padding: 6px 8px; text-align: left; }
        th { background: #E2E8F0; }
        .r { text-align: right; } tfoot td, tfoot th { font-weight: 700; background: #F1F5F9; }
        .sign { display: flex; justify-content: space-between; margin-top: 56px; }
        .sign div { border-top: 1px solid #0f172a; padding-top: 4px; min-width: 200px; text-align: center; }
        @media print { .bar { display: none; } .sheet { padding: 0; } }
    </style>
</head>
<body>
<div class="bar"><button type="button" onclick="window.print()">প্রিন্ট করুন</button><a href="{{ route('hrPayroll', ['month' => $month]) }}">← বেতন পেজে ফিরুন</a></div>
<div class="sheet">
    <h1>{{ $cfg->business_name ?? 'Virtual IT Professional' }} — বেতন শিট</h1>
    <p class="sub">{{ BnFormat::monthYear($monthDate) }} · {{ $bn($rows->count()) }} জন কর্মী</p>
    <table>
        <thead><tr><th>ক্রম</th><th>কর্মী</th><th class="r">মূল বেতন</th><th class="r">ভাতা</th><th class="r">বোনাস</th><th class="r">হাজিরার কাটা</th><th class="r">অন্যান্য কাটা</th><th class="r">নিট বেতন</th><th>অবস্থা</th><th style="width:120px">প্রাপকের সই</th></tr></thead>
        <tbody>
            @foreach($rows as $i => $r)
                <tr>
                    <td>{{ $bn($i + 1) }}</td>
                    <td><strong>{{ $r['p']->employee->full_name ?? '—' }}</strong><br><small>{{ $r['p']->employee->designation ?? '' }}</small></td>
                    <td class="r">{{ $tk($val($r, 'basic_salary')) }}</td>
                    <td class="r">{{ $tk($val($r, 'allowance')) }}</td>
                    <td class="r">{{ $tk($val($r, 'bonus')) }}</td>
                    <td class="r">{{ (float) $val($r, 'attendance_deduction') > 0 ? '− ' . $tk($val($r, 'attendance_deduction')) : ($val($r, 'attendance_cut_mode') === 'waive' && (float) $val($r, 'attendance_deduction_calc') > 0 ? 'মাফ' : '—') }}</td>
                    <td class="r">{{ ((float) $val($r, 'loan') + (float) $val($r, 'other_deduction')) > 0 ? '− ' . $tk((float) $val($r, 'loan') + (float) $val($r, 'other_deduction')) : '—' }}</td>
                    <td class="r"><strong>{{ $tk($val($r, 'net_salary')) }}</strong></td>
                    <td>{{ $statusMap[$r['p']->payment_status] ?? '' }}</td>
                    <td></td>
                </tr>
            @endforeach
        </tbody>
        <tfoot><tr><th colspan="2">মোট</th>
            <td class="r">{{ $tk($rows->sum(fn ($r) => (float) $val($r, 'basic_salary'))) }}</td>
            <td class="r">{{ $tk($rows->sum(fn ($r) => (float) $val($r, 'allowance'))) }}</td>
            <td class="r">{{ $tk($rows->sum(fn ($r) => (float) $val($r, 'bonus'))) }}</td>
            <td class="r">− {{ $tk($rows->sum(fn ($r) => (float) $val($r, 'attendance_deduction'))) }}</td>
            <td class="r">− {{ $tk($rows->sum(fn ($r) => (float) $val($r, 'loan') + (float) $val($r, 'other_deduction'))) }}</td>
            <td class="r">{{ $tk($totals['net']) }}</td><td colspan="2"></td></tr></tfoot>
    </table>
    <div class="sign"><div>প্রস্তুতকারী</div><div>প্রোপ্রাইটর</div></div>
</div>
</body>
</html>
