@php
    use App\Models\AccountForm;
    $landscape = $form->form_type === 'cheque';
    $sheet = str_starts_with($form->form_type, 'atm_') ? 'atm' : $form->form_type;
@endphp
<!doctype html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $form->typeLabel() }} — {{ $f['name'] ?? '' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap">
    <style>
        @page { size: A4 {{ $landscape ? 'landscape' : 'portrait' }}; margin: 0; }
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        html, body { margin: 0; padding: 0; }
        body { background: #CBD5E1; font-family: 'Hind Siliguri', Arial, sans-serif; }
        .fp-bar { position: sticky; top: 0; z-index: 5; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; padding: 12px 20px; background: #10273F; color: #fff; }
        .fp-bar strong { font-size: 16px; }
        .fp-bar small { display: block; color: #CBD5E1; font-size: 13px; }
        .fp-bar .fp-spacer { flex: 1 1 auto; }
        .fp-btn { display: inline-flex; align-items: center; gap: 8px; min-height: 44px; padding: 0 18px; border-radius: 10px; border: 1px solid #2D4B6E; background: transparent; color: #fff; font: inherit; font-weight: 600; text-decoration: none; cursor: pointer; }
        .fp-btn-primary { background: #14B8A6; border-color: #14B8A6; color: #052E2B; font-weight: 700; }
        .fp-stage { padding: 24px; display: flex; justify-content: center; }
        .fp-stage .fs-sheet { box-shadow: 0 12px 34px rgba(15, 23, 42, .25); }
        @media print {
            body { background: #fff; }
            .fp-bar { display: none !important; }
            .fp-stage { padding: 0; display: block; }
            .fp-stage .fs-sheet { box-shadow: none; margin: 0; page-break-after: avoid; break-after: avoid; }
        }
    </style>
</head>
<body>
    <div class="fp-bar">
        <div><strong>{{ $form->typeLabel() }}</strong><small>{{ $f['name'] ?? '' }} · {{ $f['acno'] ?? '' }} · A4 {{ $landscape ? 'আড়াআড়ি' : 'খাড়া' }}</small></div>
        <span class="fp-spacer"></span>
        <button type="button" class="fp-btn fp-btn-primary" onclick="window.print()">প্রিন্ট করুন</button>
        @if($form->account_list_id)
            <a class="fp-btn" href="{{ route('accountForms', ['id' => $form->account_list_id]) }}">ফর্ম ও আবেদন</a>
        @endif
        <a class="fp-btn" href="{{ route('accountFormRegister') }}">ফর্ম রেজিস্টার</a>
    </div>
    <div class="fp-stage">@include('adminPanel.forms.sheets.' . $sheet, ['f' => $f])</div>
    @if($auto)
        <script>
            window.addEventListener('load', function () {
                var go = function () { setTimeout(function () { window.print(); }, 150); };
                if (document.fonts && document.fonts.ready) { document.fonts.ready.then(go); } else { go(); }
            });
        </script>
    @endif
</body>
</html>
