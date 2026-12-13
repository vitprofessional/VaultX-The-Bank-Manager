@php
    use App\Models\ServiceRequest;
    use App\Support\BnFormat;
    $has = fn ($k) => in_array($k, (array) $r->services, true);
    $att = (array) $r->attachments;
    $tk = fn ($on) => '<span style="width:20px;height:20px;border:1.5px solid #111;display:inline-flex;align-items:center;justify-content:center;font-weight:700;font-size:16px;line-height:1;flex:0 0 auto">' . ($on ? '✓' : '') . '</span>';
    $acno = $r->account_no ? BnFormat::accountNo($r->account_no) : '';
@endphp
<!doctype html>
<html lang="bn">
<head>
    @include('adminPanel.desk._print-head')
    <title>সেবা আবেদন — {{ $r->customer_name }}</title>
</head>
<body>
    <div class="fp-bar">
        <div><strong>সেবা আবেদন</strong><small>{{ $r->customer_name }} · {{ $acno }} · A4 খাড়া · {{ $r->statusLabel() }}</small></div>
        <span class="fp-spacer"></span>
        <button type="button" class="fp-btn fp-btn-primary" onclick="window.print()">প্রিন্ট করুন</button>
        <a class="fp-btn" href="{{ route('serviceRequestForm') }}">আরেকটি আবেদন</a>
        <a class="fp-btn" href="{{ $admin ? route('serviceDeskRegister', ['tab' => 'service']) : route('serviceDesk') }}">{{ $admin ? 'রেজিস্টার' : 'হাব' }}</a>
    </div>
    <div class="fp-stage">
    <div class="ds-sheet" style="display:flex;flex-direction:column;font-size:14.5px;line-height:1.5">
        <div class="ds-head"><img src="{{ asset('public/img/forms/dbbl_color.png') }}" alt="ডাচ্-বাংলা ব্যাংক"><div class="ds-mid"><div style="font-family:Outfit;font-weight:700;font-size:22px">ডাচ্-বাংলা ব্যাংক লিমিটেড</div><div style="font-family:Outfit;font-weight:700;font-size:15px;color:#4B4B4B;letter-spacing:.03em">Dutch-Bangla Bank PLC</div><div style="font-size:15px;font-weight:600">ফিন্যান্সিয়াল ইনক্লুশন ডিভিশন · এজেন্ট ব্যাংকিং</div><div style="font-size:12.5px;color:#444;font-family:Outfit">Helpline 16216 · www.dutchbanglabank.com</div></div><img class="ds-agent" src="{{ asset('public/img/forms/agent_banking.jpg') }}" alt="DBBL Agent Banking"></div><div style="border-bottom:2px solid #111;margin-top:8px"></div>
        <img class="ds-wm" src="{{ asset('public/img/forms/dbbl_gray.png') }}" alt="">
        <div style="margin-top:18px">তারিখঃ <b>{{ BnFormat::digits($r->form_date->format('d/m/Y')) }}</b></div>
        <div style="margin-top:14px;line-height:1.5">ম্যানেজার<br>কুমিল্লা মোবাইল ব্যাংকিং এন্ড এজেন্ট ব্যাংকিং অফিস<br>টমছমব্রীজ, কুমিল্লা।</div>
        <div style="margin-top:16px">বিনীত নিবেদন এই যে,</div>
        <div style="margin-top:6px;text-align:justify">আমি আপনার এজেন্ট ব্যাংকিং-এর একজন নিয়মিত গ্রাহক। আমার অ্যাকাউন্টে নিম্নলিখিত সেবা প্রদানের জন্য আবেদন করছি।</div>
        <div style="margin-top:16px;font-weight:700;background:#E5E7EB;padding:4px 10px;border:1px solid #111">হিসাবের তথ্য</div>
        <table style="width:100%;border-collapse:collapse;font-size:15px"><tr><td style="border:1px solid #111;padding:8px 10px;width:50%">গ্রাহকের নামঃ <b>{{ $r->customer_name }}</b></td><td style="border:1px solid #111;padding:8px 10px">অ্যাকাউন্ট নম্বরঃ <b style="letter-spacing:.04em">{{ $acno }}</b></td></tr><tr><td colspan="2" style="border:1px solid #111;padding:8px 10px">মোবাইল নম্বরঃ <b>{{ $r->mobile }}</b></td></tr></table>
        <div class="ds-abs" style="right:64px;top:562px;transform:rotate(-6deg);border:2.5px double #1E40AF;color:#1E40AF;opacity:.85;padding:8px 18px 6px;text-align:center;font-family:Outfit;min-width:230px;border-radius:6px"><div style="font-weight:700;font-size:15px;letter-spacing:.04em">{{ mb_strtoupper($f['outlet']) }}</div><div style="height:38px"></div><div style="border-top:1.5px solid #1E40AF;padding-top:3px;font-weight:700;font-size:13px;letter-spacing:.14em">PROPRIETOR</div></div>
        <div style="margin-top:16px;font-weight:700">*এজেন্ট ব্যাংকিং অ্যাকাউন্টের যে সেবাটি নিতে ইচ্ছুক তার পাশে টিক (✓) চিহ্ন দিন</div>
        <div style="display:flex;flex-direction:column;gap:7px;margin-top:8px;padding-left:10px">
            @foreach(ServiceRequest::SERVICES as $k => [$label])
                <div style="display:flex;gap:12px;align-items:center;font-size:16px">{!! $tk($has($k)) !!}<span>{{ $label }}</span></div>
            @endforeach
            @if($has('dps_close') && $r->dps_text)
                <div style="padding-left:32px;font-size:14px">ডিপিএস/এফডিআরঃ <b>{{ $r->dps_text }}</b></div>
            @endif
        </div>
        <div style="margin-top:16px;font-weight:700">*প্রয়োজনীয় কাগজ/পরিচয়পত্র সংযোজন [প্রযোজ্য ক্ষেত্রে]</div>
        <div style="display:flex;gap:28px;margin-top:8px;padding-left:10px;flex-wrap:wrap">
            @foreach(ServiceRequest::ATTACHMENTS as $k => $label)
                <div style="display:flex;gap:12px;align-items:center;font-size:16px">{!! $tk(in_array($k, $att, true)) !!}<span>{{ $label }}</span></div>
            @endforeach
            @if($r->attachment_other)<div style="display:flex;gap:12px;align-items:center;font-size:16px">{!! $tk(true) !!}<span>{{ $r->attachment_other }}</span></div>@endif
        </div>
        <div style="margin-top:22px;text-align:justify">আমি <b>{{ $r->customer_name }}</b> ঘোষণা করছি যে, উপরোক্ত অ্যাকাউন্ট নম্বরটি আমার নিজের এবং উপরে প্রদত্ত সকল তথ্য সঠিক। যেকোনো ধরনের ভুল তথ্যের জন্য আমি দায়ী থাকব।</div>
        <div style="margin-top:40px;display:flex;justify-content:flex-end"><div style="text-align:center;min-width:200px;border-top:1px solid #111;padding-top:4px">গ্রাহকের স্বাক্ষর</div></div>
        <div style="margin-top:auto;padding-top:14px"><div style="font-weight:700;font-size:14px;margin-bottom:6px">*শুধুমাত্র অফিস কর্মকর্তার ব্যবহারের জন্যঃ</div>
            <div style="display:grid;grid-template-columns:1fr 1fr;border:1px solid #111;font-size:14px"><div style="padding:10px 12px;border-right:1px solid #111;min-height:100px">সকল তথ্য যাচাই পূর্বক সুপারিশ করা হল।<div style="margin-top:24px">যাচাইকারীর স্বাক্ষর ------------------</div><div style="margin-top:6px">যাচাইকারীর আইডি ------------------</div></div><div style="padding:10px 12px;min-height:100px">সকল তথ্য যাচাই পূর্বক সেবা দেওয়া হল।<div style="margin-top:24px">অনুমোদনকারীর স্বাক্ষর ------------------</div><div style="margin-top:6px">অনুমোদনকারীর আইডি ------------------</div><div style="margin-top:6px">তারিখ ও সিল ------------------</div></div></div></div>
    </div>
    </div>
    @if($auto)
        <script>window.addEventListener('load', function () { var go = function () { setTimeout(function () { window.print(); }, 150); }; if (document.fonts && document.fonts.ready) { document.fonts.ready.then(go); } else { go(); } });</script>
    @endif
</body>
</html>
