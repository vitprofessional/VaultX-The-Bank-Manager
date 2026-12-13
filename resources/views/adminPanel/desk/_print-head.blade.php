<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&family=Hind+Siliguri:wght@400;500;600;700&display=swap">
<style>
    @page { size: A4 portrait; margin: 0; }
    * { -webkit-print-color-adjust: exact; print-color-adjust: exact; box-sizing: border-box; }
    html, body { margin: 0; padding: 0; }
    body { background: #CBD5E1; font-family: 'Hind Siliguri', Arial, sans-serif; }
    .fp-bar { position: sticky; top: 0; z-index: 5; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; padding: 12px 20px; background: #10273F; color: #fff; }
    .fp-bar strong { font-size: 16px; } .fp-bar small { display: block; color: #CBD5E1; font-size: 13px; } .fp-bar .fp-spacer { flex: 1 1 auto; }
    .fp-btn { display: inline-flex; align-items: center; gap: 8px; min-height: 44px; padding: 0 18px; border-radius: 10px; border: 1px solid #2D4B6E; background: transparent; color: #fff; font: inherit; font-weight: 600; text-decoration: none; cursor: pointer; }
    .fp-btn-primary { background: #14B8A6; border-color: #14B8A6; color: #052E2B; font-weight: 700; }
    .fp-stage { padding: 24px; display: flex; justify-content: center; }
    .ds-sheet { width: 794px; height: 1123px; background: #fff; color: #111; padding: 46px 56px; position: relative; overflow: hidden; box-shadow: 0 12px 34px rgba(15, 23, 42, .25); font-size: 15px; line-height: 1.6; }
    .ds-head { display: grid; grid-template-columns: 92px 1fr 92px; align-items: center; gap: 12px; }
    .ds-head img { display: block; max-width: 100%; max-height: 70px; object-fit: contain; }
    .ds-head .ds-agent { justify-self: end; }
    .ds-head .ds-mid { text-align: center; line-height: 1.3; }
    .ds-wm { position: absolute; left: 50%; top: 52%; width: 520px; transform: translate(-50%, -50%); opacity: .07; pointer-events: none; z-index: 0; }
    .ds-sheet > *:not(.ds-wm) { position: relative; z-index: 1; }
    .ds-sheet > .ds-abs { position: absolute; }
    @media print { body { background: #fff; } .fp-bar { display: none !important; } .fp-stage { padding: 0; display: block; } .ds-sheet { box-shadow: none; margin: 0; page-break-after: avoid; break-after: avoid; } }
</style>
