@php
    $variants = [1 => 'Classic', 2 => 'Modern', 3 => 'Premium'];
    $title = $e->designation ?: 'Employee';
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ID Card — {{ $e->full_name }}</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&family=Hind+Siliguri:wght@400;500;600;700&display=swap">
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        html, body { margin: 0; padding: 0; }
        body { background: #CBD5E1; font-family: 'Outfit', 'Hind Siliguri', Arial, sans-serif; color: #0F172A; }
        .pb-bar { position: sticky; top: 0; z-index: 5; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; padding: 12px 20px; background: #10273F; color: #fff; }
        .pb-bar strong { font-size: 16px; } .pb-bar small { display: block; color: #CBD5E1; font-size: 13px; }
        .pb-sp { flex: 1 1 auto; }
        .pb-btn { display: inline-flex; align-items: center; min-height: 44px; padding: 0 18px; border-radius: 10px; border: 1px solid #2D4B6E; background: transparent; color: #fff; font: inherit; font-weight: 600; text-decoration: none; cursor: pointer; }
        .pb-btn-primary { background: #14B8A6; border-color: #14B8A6; color: #052E2B; font-weight: 700; }
        .pb-seg { display: inline-flex; border: 1px solid #2D4B6E; border-radius: 10px; overflow: hidden; }
        .pb-seg a { padding: 0 16px; min-height: 42px; display: inline-flex; align-items: center; color: #CBD5E1; text-decoration: none; font-weight: 600; }
        .pb-seg a.on { background: #fff; color: #10273F; }
        .stage { padding: 28px; display: flex; gap: 40px; justify-content: center; flex-wrap: wrap; align-items: flex-start; }
        .side h2 { margin: 0 0 12px; font-size: 16px; }
        .zoomer { zoom: 1.7; }

        /* ===== কার্ড ===== */
        .card { width: 54mm; height: 86mm; border-radius: 3mm; overflow: hidden; background: #fff; box-shadow: 0 4px 14px rgba(15,23,42,.2); display: flex; flex-direction: column; position: relative; font-size: 7.6pt; line-height: 1.3; }
        .tri { height: 1.1mm; flex: 0 0 auto; background: linear-gradient(90deg, #1E4FA8 0 33.3%, #E2231A 33.3% 66.6%, #0A9548 66.6%); }
        .logo-chip { background: #fff; border-radius: 1.4mm; padding: 1mm 1.6mm; display: inline-flex; }
        .logo-chip img { height: 6.4mm; display: block; }
        .photo { overflow: hidden; display: flex; align-items: center; justify-content: center; font-weight: 700; background: #E2E8F0; color: #0B3B8C; }
        .photo img { width: 100%; height: 100%; object-fit: cover; }
        .nm { font-weight: 700; line-height: 1.2; }
        .ds { font-weight: 600; }
        .rows { display: grid; grid-template-columns: max-content 1fr; gap: 0; font-size: 7.6pt; margin: 0; }
        .rows dt, .rows dd { margin: 0; padding: 1.05mm 0; border-bottom: .2mm solid #E2E8F0; }
        .rows dt { color: #64748B; padding-right: 3mm; } .rows dd { font-weight: 600; text-align: right; }
        .rows dd.m { font-variant-numeric: tabular-nums; letter-spacing: .1pt; }

        /* পেছন (সব ধরনে একই কাঠামো) */
        .back { padding: 4.2mm 4.2mm 0; flex: 1 1 auto; display: flex; flex-direction: column; }
        .back h4 { margin: 0 0 1.4mm; font-size: 8.4pt; letter-spacing: .3pt; text-transform: uppercase; }
        .back ol { margin: 0; padding-left: 3.6mm; color: #475569; line-height: 1.5; font-size: 7pt; }
        .back .qrrow { display: flex; gap: 3mm; align-items: center; margin-top: 3.2mm; padding-top: 3mm; border-top: .2mm solid #E2E8F0; }
        .back .qrrow img { width: 19mm; height: 19mm; flex: 0 0 auto; }
        .back .ret { font-size: 6.8pt; color: #475569; line-height: 1.45; }
        .back .ret b { display: block; color: #0F172A; font-size: 7.4pt; margin-bottom: .6mm; }
        .sigblock { margin-top: auto; padding: 0 4.2mm 3.6mm; }
        .sigblock .space { height: 9mm; }
        .sigblock .line { border-top: .3mm solid #334155; padding-top: 1mm; text-align: center; font-size: 6.8pt; color: #334155; font-weight: 600; }
        .sigblock .line small em { display: block; font-style: normal; font-weight: 700; color: #0F172A; font-size: 7.2pt; }
        .v3 .sigblock .line small em { color: #fff; }
        .sigblock .line small { display: block; font-weight: 400; color: #64748B; font-size: 6.2pt; }

        /* ===== ১: Classic ===== */
        .v1 .f-head { padding: 3.4mm 4mm 2.6mm; display: flex; align-items: center; justify-content: space-between; gap: 2mm; }
        .v1 .f-head .logo-chip { padding: 0; } .v1 .f-head img { height: 8mm; }
        .v1 .f-head .tag { text-align: right; line-height: 1.2; }
        .v1 .f-head .tag b { display: block; color: #0B3B8C; font-size: 8.6pt; line-height: 1.2; }
        .v1 .idlabel { font-size: 6.4pt; letter-spacing: 1.2pt; color: #64748B; font-weight: 600; margin: -.6mm 0 2mm; }
        .v1 .f-head .tag span { color: #64748B; font-size: 6.2pt; }
        .v1 .f-main { padding: 2.8mm 4mm 0; text-align: center; flex: 1 1 auto; }
        .v1 .photo { width: 22mm; height: 25mm; margin: 0 auto; border-radius: 1.6mm; border: .5mm solid #0B3B8C; font-size: 20pt; }
        .v1 .nm { font-size: 11pt; margin-top: 2.6mm; color: #0F172A; }
        .v1 .ds { color: #BE185D; font-size: 8pt; margin: .4mm 0 2.2mm; }
        .v1 .rows { text-align: left; }
        .v1 .f-foot { background: #0B3B8C; color: #fff; text-align: center; padding: 2mm 4mm; font-size: 7pt; font-weight: 600; letter-spacing: .3pt; }
        .v1 .back h4 { color: #0B3B8C; }

        /* ===== ২: Modern ===== */
        .v2 .f-head { background: #0B3B8C; color: #fff; padding: 3.6mm 4mm 15mm; position: relative; }
        .v2 .f-head::after { content: ''; position: absolute; left: 0; right: 0; bottom: -.1mm; height: 6mm; background: #fff; clip-path: polygon(0 100%, 100% 0, 100% 100%); }
        .v2 .f-head .brand { display: flex; align-items: center; gap: 2mm; }
        .v2 .f-head .brand b { display: block; font-size: 8pt; line-height: 1.2; }
        .v2 .f-head .brand span.s { display: block; font-size: 6.6pt; color: #BFD2F2; }
        .v2 .photo { width: 24mm; height: 24mm; border-radius: 2mm; border: 1mm solid #fff; box-shadow: 0 1mm 3mm rgba(15,23,42,.25); margin: -11mm 0 0 4mm; position: relative; z-index: 2; font-size: 20pt; }
        .v2 .f-main { padding: 2.4mm 4mm 0; flex: 1 1 auto; }
        .v2 .id-pill { position: absolute; right: 4mm; top: 33mm; background: #E2231A; color: #fff; font-weight: 700; font-size: 6.4pt; letter-spacing: .8pt; padding: .8mm 2.2mm; border-radius: 99px; z-index: 3; }
        .v2 .nm { font-size: 11pt; margin-top: .4mm; }
        .v2 .ds { color: #0B3B8C; font-size: 8pt; margin-bottom: 2mm; }
        .v2 .f-foot { padding: 1.8mm 4mm; font-size: 6.8pt; color: #475569; display: flex; justify-content: space-between; border-top: .2mm solid #E2E8F0; }
        .v2 .back h4 { color: #0B3B8C; border-left: 1mm solid #E2231A; padding-left: 2mm; }

        /* ===== ৩: Premium (গাঢ়) ===== */
        .v3 { background: #0C2340; color: #fff; }
        .v3 .f-head { padding: 3.4mm 4mm 0; text-align: center; }
        .v3 .f-head img { height: 7mm; } .v3 .f-head .logo-chip { padding: 1mm 2mm; }
        .v3 .f-head b { display: block; margin-top: 1.6mm; font-size: 7.6pt; letter-spacing: .4pt; }
        .v3 .f-head > span:not(.logo-chip) { display: block; font-size: 6.6pt; color: #9FB4D3; margin-top: .3mm; }
        .v3 .f-main { padding: 3mm 4mm 0; text-align: center; flex: 1 1 auto; }
        .v3 .photo { width: 22mm; height: 22mm; border-radius: 50%; margin: 0 auto; border: .6mm solid #D4AF37; box-shadow: 0 0 0 1.2mm #0C2340, 0 0 0 1.5mm rgba(212,175,55,.45); font-size: 20pt; background: #16345C; color: #D4AF37; }
        .v3 .nm { font-size: 11pt; margin-top: 2.6mm; }
        .v3 .ds { color: #D4AF37; font-size: 7.8pt; letter-spacing: .6pt; text-transform: uppercase; margin: .6mm 0 2.4mm; }
        .v3 .rows dt { color: #9FB4D3; } .v3 .rows dt, .v3 .rows dd { border-bottom-color: rgba(255,255,255,.12); }
        .v3 .rows { text-align: left; }
        .v3 .f-foot { padding: 1.8mm 4mm; font-size: 6.8pt; color: #9FB4D3; text-align: center; }
        .v3 .tri { background: #D4AF37; height: .9mm; }
        .v3 .back h4 { color: #D4AF37; } .v3 .back ol { color: #C7D4E8; } .v3 .ret { color: #C7D4E8; } .v3 .ret b { color: #fff; }
        .v3 .back .qrrow { border-top-color: rgba(255,255,255,.15); }
        .v3 .qrrow img { background: #fff; padding: 1mm; border-radius: 1mm; }
        .v3 .sigblock .line { border-top-color: #D4AF37; color: #E2E8F0; } .v3 .sigblock .line small { color: #9FB4D3; }

        @media print {
            body { background: #fff; } .pb-bar { display: none !important; } .side h2 { display: none; }
            .zoomer { zoom: 1; } .stage { padding: 0; gap: 10mm; justify-content: flex-start; }
            .card { box-shadow: none; outline: .2mm solid #CBD5E1; }
        }
    </style>
</head>
<body>
    <div class="pb-bar">
        <div><strong>Employee ID Card</strong><small>{{ $e->full_name }} · {{ $e->employee_code }} · 54×86 mm, front &amp; back</small></div>
        <span class="pb-sp"></span>
        <span class="pb-seg" role="group" aria-label="Design">
            @foreach($variants as $n => $label)
                <a href="{{ route('hrEmployeeIdCardPreview', ['id' => $e->id, 'v' => $n]) }}" class="{{ $variant === $n ? 'on' : '' }}" @if($variant === $n) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </span>
        <button type="button" class="pb-btn pb-btn-primary" onclick="window.print()">Print</button>
        <a class="pb-btn" href="{{ route('hrEmployeeEdit', ['id' => $e->id]) }}">Employee details</a>
        <a class="pb-btn" href="{{ route('hrEmployeeIndex') }}">Employee list</a>
    </div>

    <div class="stage">
        {{-- ===== সামনে ===== --}}
        <div class="side">
            <h2>Front</h2>
            <div class="zoomer"><div class="card v{{ $variant }}">
                @if($variant === 1)
                    <div class="f-head">
                        <span class="logo-chip"><img src="{{ asset('public/img/forms/dbbl_color.png') }}" alt="{{ $bank }}"></span>
                        <div class="tag"><b>{{ $bank }}</b>@if($tagline)<span>{{ $tagline }}</span>@endif</div>
                    </div>
                    <div class="tri"></div>
                    <div class="f-main">
                        <div class="idlabel">EMPLOYEE ID CARD</div>
                        <div class="photo">@if($photo)<img src="{{ $photo }}" alt="">@else{{ $initial }}@endif</div>
                        <div class="nm">{{ $e->full_name }}</div>
                        <div class="ds">{{ $title }}</div>
                        <dl class="rows">
                            <dt>ID No.</dt><dd class="m">{{ $e->employee_code }}</dd>
                            <dt>Mobile</dt><dd class="m">{{ $e->mobile ?: '—' }}</dd>
                            <dt>Joined</dt><dd>{{ $joined }}</dd>
                        </dl>
                    </div>
                    <div class="f-foot">Valid till {{ $validTill }}</div>
                @elseif($variant === 2)
                    <div class="f-head">
                        <div class="brand">
                            <span class="logo-chip"><img src="{{ asset('public/img/forms/dbbl_color.png') }}" alt="{{ $bank }}"></span>
                            <div><b>{{ $bank }}</b>@if($tagline)<span class="s">{{ $tagline }}</span>@endif</div>
                        </div>
                    </div>
                    <div class="id-pill">EMPLOYEE</div>
                    <div class="photo">@if($photo)<img src="{{ $photo }}" alt="">@else{{ $initial }}@endif</div>
                    <div class="f-main">
                        <div class="nm">{{ $e->full_name }}</div>
                        <div class="ds">{{ $title }}</div>
                        <dl class="rows">
                            <dt>ID No.</dt><dd class="m">{{ $e->employee_code }}</dd>
                            <dt>Mobile</dt><dd class="m">{{ $e->mobile ?: '—' }}</dd>
                            <dt>Joined</dt><dd>{{ $joined }}</dd>
                        </dl>
                    </div>
                    <div class="f-foot"><span>Valid till</span><b>{{ $validTill }}</b></div>
                    <div class="tri"></div>
                @else
                    <div class="f-head">
                        <span class="logo-chip"><img src="{{ asset('public/img/forms/dbbl_color.png') }}" alt="{{ $bank }}"></span>
                        <b>{{ $bank }}</b>
                        @if($tagline)<span>{{ $tagline }}</span>@endif
                    </div>
                    <div class="f-main">
                        <div class="photo">@if($photo)<img src="{{ $photo }}" alt="">@else{{ $initial }}@endif</div>
                        <div class="nm">{{ $e->full_name }}</div>
                        <div class="ds">{{ $title }}</div>
                        <dl class="rows">
                            <dt>ID No.</dt><dd class="m">{{ $e->employee_code }}</dd>
                            <dt>Mobile</dt><dd class="m">{{ $e->mobile ?: '—' }}</dd>
                            <dt>Joined</dt><dd>{{ $joined }}</dd>
                        </dl>
                    </div>
                    <div class="f-foot">Valid till {{ $validTill }}</div>
                    <div class="tri"></div>
                @endif
            </div></div>
        </div>

        {{-- ===== পেছনে ===== --}}
        <div class="side">
            <h2>Back</h2>
            <div class="zoomer"><div class="card v{{ $variant }}">
                <div class="back">
                    <h4>Terms of use</h4>
                    <ol>
                        <li>This card is the property of the outlet; carry it at all times in the office.</li>
                        <li>It is not transferable. Report loss immediately.</li>
                        <li>Return the card when employment ends.</li>
                    </ol>
                    <div class="qrrow">
                        <img src="{{ $qr }}" alt="Employee QR code">
                        <div class="ret"><b>If found, please return to</b>{{ $outlet }}@if($location)<br>{{ $location }}@endif @if($phone)<br>{{ $phone }}@endif</div>
                    </div>
                </div>
                <div class="sigblock">
                    <div class="space"></div>
                    <div class="line">Authorised Signature<small>@if($signName)<em>{{ $signName }}</em>@endif{{ $signTitle }} · {{ $outlet }}</small></div>
                </div>
                <div class="tri"></div>
            </div></div>
        </div>
    </div>
</body>
</html>
