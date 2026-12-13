{{-- অ্যাকাউন্ট ও ডিপিএস কার্ডের স্টাইল (ডিজাইন A) আর প্রিন্টে শুধু কার্ড --}}
<style>
    /* ===== অ্যাকাউন্ট কার্ড (ডিজাইন A) — ৮৯×৫১ মিমি ===== */
    .account-print-wrap { width: 89mm; max-width: 89mm; margin: 0 auto; }
    .ac-card { position: relative; width: 89mm; height: 51mm; overflow: hidden; border-radius: 2.6mm; background: #fff; border: 0.2mm solid #CBD5E1; box-shadow: 0 0.6mm 2.4mm rgba(15, 23, 42, .16); font-family: "Outfit", "Hind Siliguri", sans-serif; font-size: 2.7mm; line-height: 1.2; color: #0F172A; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .ac-card .ac-bn { font-family: "Hind Siliguri", "Outfit", sans-serif; }
    .ac-card .ac-num { font-variant-numeric: tabular-nums; letter-spacing: .08em; }
    .ac-top { display: flex; align-items: center; justify-content: space-between; gap: 1.5mm; padding: 1.5mm 2.6mm 1mm; }
    .ac-top .ac-side-logo { height: 5.6mm; max-width: 13mm; object-fit: contain; border-radius: .8mm; }
    .ac-brand { display: flex; align-items: center; gap: 1.4mm; min-width: 0; }
    .ac-brand img { height: 5.6mm; max-width: 10mm; object-fit: contain; }
    .ac-brand b { font-size: 4mm; font-weight: 800; color: #0B3B8C; letter-spacing: -.01em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .ac-rule { height: .7mm; background: linear-gradient(90deg, #1E4FA8 0 33.3%, #E2231A 33.3% 66.6%, #0A9548 66.6%); }
    .ac-meta { text-align: center; font-size: 2.3mm; color: #334155; padding: .9mm 1.5mm 1mm; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .ac-meta b { color: #0F172A; font-weight: 700; }
    .ac-title { margin: 0 2.6mm; background: #0B3B8C; color: #fff; font-weight: 700; font-size: 2.7mm; letter-spacing: .1em; text-align: center; padding: .6mm 0; border-radius: .8mm .8mm 0 0; }
    .ac-table { margin: 0 2.6mm; width: calc(100% - 5.2mm); border-collapse: collapse; font-size: 2.6mm; table-layout: fixed; }
    .ac-table th, .ac-table td { border: .2mm solid #CBD5E1; padding: 1mm 1.1mm; text-align: left; vertical-align: middle; color: #0F172A; overflow: hidden; }
    .ac-table th { background: #F1F5F9; color: #334155; font-weight: 600; white-space: nowrap; }
    .ac-table td { font-weight: 500; word-break: break-word; }
    .ac-table td.ac-big { font-size: 3.5mm; font-weight: 700; }
    .ac-fing { display: flex; align-items: center; gap: .3mm; white-space: nowrap; }
    .ac-fing i { width: 1.3mm; height: 1.3mm; flex: 0 0 1.3mm; border-radius: 50%; border: .2mm solid #94A3B8; background: #fff; }
    .ac-fing i.on { background: #0B3B8C; border-color: #0B3B8C; }
    .ac-fing .ac-sep { display: block; width: .3mm; height: 2.2mm; background: #94A3B8; margin: 0 .5mm; flex: 0 0 .3mm; }
    .ac-fing b { margin-left: .6mm; font-size: 2.5mm; font-weight: 700; color: #0B3B8C; }
    .ac-fing .ac-none { font-weight: 500; color: #64748B; }
    .ac-foot { position: absolute; left: 0; right: 0; bottom: 0; box-sizing: border-box; background: #F8FAFC; border-top: .2mm solid #E2E8F0; font-size: 2.15mm; line-height: 1.2; color: #334155; text-align: center; padding: .8mm 2mm; white-space: normal; overflow-wrap: anywhere; text-wrap: balance; }
    .ac-foot span { white-space: nowrap; }
    .ac-foot b { color: #0F172A; font-weight: 700; }

    /* স্ক্রিনে কার্ড একটু বড় করে দেখানো; প্রিন্টে আসল মাপ */
    @media screen { .bm-ac-stage .account-print-wrap { zoom: 1.5; } }
    @media screen and (max-width: 640px) { .bm-ac-stage .account-print-wrap { zoom: 1; } }

    @media print {
        @page { size: auto; margin: 0; }
        html, body { background: #fff !important; margin: 0 !important; padding: 0 !important; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        .noprint { display: none !important; }
        #printArea { padding: 8mm 6mm 0 !important; margin: 0 !important; break-inside: avoid !important; page-break-inside: avoid !important; }
        #printArea .account-print-wrap { width: 89mm !important; max-width: 89mm !important; margin: 0 !important; }
        #printArea .ac-card { box-shadow: none !important; border-color: #94A3B8 !important; }
    }
    /* নতুন পেজ কাঠামো: প্রিন্টে শুধু কার্ড */
    .bm-ac-stage { display: flex; justify-content: center; align-items: flex-start; padding: 28px 16px; border-radius: 14px; background: repeating-linear-gradient(45deg, #F4F6F9, #F4F6F9 10px, #EEF1F5 10px, #EEF1F5 20px); }
    @media print {
        .bm-ac-layout > :not(.bm-ac-card-panel), .bm-ac-card-panel > .bm-panel-head, .bm-ac-card-panel > .bm-panel-foot { display: none !important; }
        .bm-ac-layout, .bm-ac-card-panel, .bm-ac-card-panel > .bm-panel-body, .bm-ac-stage { display: block !important; border: 0 !important; padding: 0 !important; margin: 0 !important; background: #fff !important; }
        .bm-page { gap: 0 !important; }
    }
</style>
