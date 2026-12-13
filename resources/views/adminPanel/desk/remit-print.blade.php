@php
    use App\Models\Remittance;
    use App\Support\BnFormat;
    $amount = BnFormat::wordsEn($r->amount);
    $gh = fn ($t) => '<div style="background:#4B4B4B;color:#fff;font-family:Outfit;font-weight:700;font-size:14px;padding:5px 10px;letter-spacing:.02em">' . $t . '</div>';
    $cell = function ($label, $value, $extra = '') {
        return '<div style="border:1px solid #777;margin:0 -1px -1px 0;padding:6px 10px;min-height:48px;' . $extra . '"><div style="font-family:Outfit;font-weight:600;font-size:11.5px;color:#333">' . e($label) . '</div><div style="font-size:15px;font-weight:600;word-break:break-word">' . e($value) . '</div></div>';
    };
    $amountText = number_format((float) $r->amount, fmod((float) $r->amount, 1) > 0 ? 2 : 0);
@endphp
<!doctype html>
<html lang="bn">
<head>
    @include('adminPanel.desk._print-head')
    <title>রেমিট্যান্স পেমেন্ট ফর্ম — {{ $r->receiver_name }}</title>
</head>
<body>
    <div class="fp-bar">
        <div><strong>রেমিট্যান্স পেমেন্ট ফর্ম</strong><small>{{ $r->receiver_name }} · Tk {{ $amountText }} · A4 খাড়া · {{ $r->statusLabel() }}</small></div>
        <span class="fp-spacer"></span>
        <button type="button" class="fp-btn fp-btn-primary" onclick="window.print()">প্রিন্ট করুন</button>
        <a class="fp-btn" href="{{ route('remittanceForm') }}">আরেকটি ফর্ম</a>
        <a class="fp-btn" href="{{ $admin ? route('serviceDeskRegister') : route('serviceDesk') }}">{{ $admin ? 'রেজিস্টার' : 'হাব' }}</a>
    </div>
    <div class="fp-stage">
    <div class="ds-sheet">
        <img class="ds-wm" src="{{ asset('public/img/forms/dbbl_gray.png') }}" alt="">
        <div class="ds-head"><img src="{{ asset('public/img/forms/dbbl_color.png') }}" alt="Dutch-Bangla Bank"><div class="ds-mid"><div style="font-family:Outfit;font-weight:700;font-size:24px">Dutch-Bangla Bank PLC</div><div style="font-family:Outfit;font-weight:700;font-size:17px;color:#1D4ED8;text-decoration:underline">REMITTANCE</div><div style="font-family:Outfit;font-weight:600;font-size:13px">Customer Payment Request Form</div><div style="font-family:Outfit;font-size:11.5px;color:#444">Agent Banking · Helpline 16216 · www.dutchbanglabank.com</div></div><img class="ds-agent" src="{{ asset('public/img/forms/agent_banking.jpg') }}" alt="DBBL Agent Banking"></div>
        <div style="border-top:2px solid #333;margin-top:10px"></div>
        <div style="display:grid;grid-template-columns:1.2fr 1.2fr 1fr;gap:10px;background:#F1F5F9;padding:8px 12px;margin-top:8px">
            <div><div style="font-family:Outfit;font-size:10.5px;color:#475569;font-weight:600">OUTLET / SUB-AGENT</div><b style="font-family:Outfit">{{ $f['outlet'] }}</b></div>
            <div><div style="font-family:Outfit;font-size:10.5px;color:#475569;font-weight:600">LOCATION</div><b style="font-family:Outfit;font-size:14px">{{ $f['location'] }}</b></div>
            <div><div style="font-family:Outfit;font-size:10.5px;color:#475569;font-weight:600">DATE</div><b style="font-family:Outfit">{{ $r->form_date->format('d / m / Y') }}</b></div>
        </div>
        <div style="margin:12px 0 8px;font-family:Outfit;font-size:13px;font-weight:600">Please complete the required information clearly and present a valid photo ID when receiving the remittance.</div>
        {!! $gh('RECEIVER INFORMATION') !!}
        <div style="display:grid;grid-template-columns:1fr 1fr;padding-right:1px">
            {!! $cell("Receiver's Full Name", $r->receiver_name) !!}{!! $cell('Mobile Number', $r->receiver_mobile) !!}
            {!! $cell('Present Address', $r->receiver_address) !!}{!! $cell('ID Number', $r->id_number) !!}
            {!! $cell("Father's / Husband's Name", $r->receiver_father) !!}
            <div style="border:1px solid #777;margin:0 -1px -1px 0;padding:6px 10px;min-height:48px"><div style="font-family:Outfit;font-weight:600;font-size:11.5px">Type:
                @foreach(Remittance::ID_TYPES as $k => $l)<span style="font-weight:500;margin-right:10px;white-space:nowrap">{{ $r->id_type === $k ? '☑' : '☐' }} {{ $l }}</span>@endforeach</div>
                <div style="font-family:Outfit;font-weight:600;font-size:11.5px;margin-top:2px">PIN / Reference Number</div><div style="font-size:15px;font-weight:600">{{ $r->reference_no }}</div></div>
        </div>
        <div style="height:16px"></div>
        {!! $gh('SENDER INFORMATION') !!}
        <div style="display:grid;grid-template-columns:1fr 1fr;padding-right:1px">{!! $cell("Sender's Full Name", $r->sender_name) !!}{!! $cell('Sending Country', $r->sender_country) !!}</div>
        <div style="height:16px"></div>
        {!! $gh('REMITTANCE DETAILS') !!}
        <div style="display:grid;grid-template-columns:1fr 1fr;padding-right:1px">{!! $cell('Amount (BDT)', $amountText) !!}{!! $cell('Remarks :', $r->remarks) !!}</div>
        <div style="border:1px solid #777;border-top:0;padding:6px 10px;min-height:58px"><div style="font-family:Outfit;font-weight:600;font-size:11.5px">Amount in Words:</div><div style="font-size:14.5px;font-weight:600">{{ BnFormat::words($r->amount) }} <span style="font-family:Outfit;font-weight:500;font-size:13px">({{ $amount }})</span></div></div>
        <div style="height:16px"></div>
        {!! $gh('VERIFICATION &amp; AUTHORIZATION') !!}
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;border:1px solid #777;border-top:0;min-height:150px;font-family:Outfit;font-size:12.5px;font-weight:600">
            <div style="padding:8px 10px;display:flex;flex-direction:column;justify-content:flex-end">Receiver's Signature</div>
            <div style="border-left:1px solid #777;padding:8px 10px;text-align:center;display:flex;flex-direction:column;justify-content:flex-end;gap:6px;align-items:center"><div style="border:2.5px double #1E40AF;color:#1E40AF;opacity:.88;padding:6px 12px 5px;border-radius:6px;min-width:150px;font-family:Outfit"><div style="font-weight:700;font-size:11.5px;letter-spacing:.02em;white-space:nowrap">{{ mb_strtoupper($f['outlet']) }}</div><div style="height:24px"></div><div style="border-top:1.5px solid #1E40AF;padding-top:2px;font-weight:700;font-size:11.5px;letter-spacing:.14em">TELLER</div></div><span style="font-size:12px">Verified By</span></div>
            <div style="border-left:1px solid #777;padding:8px 10px;text-align:center;display:flex;flex-direction:column;justify-content:flex-end;gap:6px;align-items:center"><div style="border:2.5px double #1E40AF;color:#1E40AF;opacity:.88;padding:6px 12px 5px;border-radius:6px;min-width:150px;font-family:Outfit"><div style="font-weight:700;font-size:11.5px;letter-spacing:.02em;white-space:nowrap">{{ mb_strtoupper($f['outlet']) }}</div><div style="height:24px"></div><div style="border-top:1.5px solid #1E40AF;padding-top:2px;font-weight:700;font-size:11.5px;letter-spacing:.14em">PROPRIETOR</div></div><span style="font-size:12px">Authorized Signature</span></div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;border:1px solid #777;border-top:0;font-family:Outfit;font-size:13px;font-weight:600">
            <div style="padding:8px 10px">ID Checked: ☐Yes ☐No</div><div style="border-left:1px solid #777;padding:8px 10px">Payment Status: ☐Paid ☐Hold</div><div style="border-left:1px solid #777;padding:8px 10px;text-align:center">Seal / Stamp</div>
        </div>
        <div style="font-family:Outfit;font-size:12px;margin-top:8px;color:#333">For official remittance payment processing only. Please verify identity and transaction reference before payment.</div>
    </div>
    </div>
    @if($auto)
        <script>window.addEventListener('load', function () { var go = function () { setTimeout(function () { window.print(); }, 150); }; if (document.fonts && document.fonts.ready) { document.fonts.ready.then(go); } else { go(); } });</script>
    @endif
</body>
</html>
