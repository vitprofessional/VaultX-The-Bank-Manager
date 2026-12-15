{{-- দীর্ঘদিন লেনদেন না থাকায় ডরমেন্ট অ্যাকাউন্ট চালুর আবেদন — A4 খাড়া --}}
@php
    $fill = 'display:inline-block;border-bottom:1px dotted #333;text-align:center;font-family:Arial,sans-serif;font-weight:700;font-size:15px;color:#1E3A8A;padding:0 6px';
    $val = 'font-family:Arial,sans-serif;font-weight:700;font-size:15px;color:#1E3A8A';
@endphp
<div class="fs-sheet fs-a4" style="width:794px;height:1123px;background:#fff;box-sizing:border-box;padding:44px 92px 70px;font-family:'Hind Siliguri','SolaimanLipi',sans-serif;color:#111;font-size:15px;line-height:2;display:flex;flex-direction:column">
    <div style="display:grid;grid-template-columns:90px 1fr 90px;align-items:center;gap:12px;border-bottom:2px solid #111;padding-bottom:8px;margin-bottom:16px;line-height:1.3">
        <img src="{{ asset('public/img/forms/dbbl_color.png') }}" alt="ডাচ্-বাংলা ব্যাংক" style="display:block;max-width:100%;max-height:66px;object-fit:contain">
        <div style="text-align:center"><div style="font-weight:700;font-size:21px">ডাচ্-বাংলা ব্যাংক পিএলসি</div><div style="font-family:Arial,sans-serif;font-weight:700;font-size:14px;color:#4B4B4B;letter-spacing:.03em">Dutch-Bangla Bank PLC</div><div style="font-size:14px;font-weight:600">এজেন্ট ব্যাংকিং</div><div style="font-family:Arial,sans-serif;font-size:12px;color:#444">Helpline 16216 · www.dutchbanglabank.com</div></div>
        <img src="{{ asset('public/img/forms/agent_banking.jpg') }}" alt="DBBL Agent Banking" style="display:block;max-width:100%;max-height:66px;object-fit:contain;justify-self:end">
    </div>
    <div style="text-align:right">তারিখ: <span data-bind="dateBn">{{ $f['dateBn'] }}</span></div>
    <div>বরাবর,<br>হেড অব এজেন্ট ব্যাংকিং<br>ডাচ্-বাংলা ব্যাংক পিএলসি<br>৪৭, মতিঝিল বাণিজ্যিক এলাকা<br>ঢাকা-১০০০।</div>
    <div style="margin-top:14px"><b>বিষয়:</b> দীর্ঘ দিন লেনদেন না করায় Dormant একাউন্ট চালু প্রসঙ্গে।</div>
    <div style="margin-top:22px">জনাব,</div>
    <p style="margin:4px 0 0;text-align:justify">যথাবিহিত সম্মান প্রদর্শন পূর্বক এই যে আমি <span style="{{ $fill }};min-width:230px">{{ $f['name'] }}</span>। আমি ডাচ্-বাংলা ব্যাংক এজেন্ট ব্যাংকিং এর অধীন <span style="{{ $fill }};min-width:220px">{{ mb_strtoupper($f['outlet']) }}</span> আউটলেট থেকে একটি একাউন্ট করি, যার হিসাব নং <span style="{{ $fill }};min-width:170px">{{ $f['acno'] }}</span>। ব্যক্তিগত কারণে আমি দীর্ঘদিন একাউন্টে লেনদেন করতে পারি নাই এজন্য আমার একাউন্টটি Dormant হয়ে যায়। কিন্তু বর্তমানে আমি একাউন্টে নিয়মিত লেনদেন করতে চাই।</p>
    <p style="margin:16px 0 0;text-align:justify">অতএব, জনাবের নিকট আকুল আবেদন আমি যেন এখন থেকে একাউন্টে নিয়মিত লেনদেন করতে পারি, সে ব্যবস্থা গ্রহণ করে আমাকে বাধিত করিবেন।</p>
    <div style="display:flex;justify-content:space-between;align-items:flex-end;margin-top:60px">
        <div>বিনীত</div>
        <div style="text-align:center;font-family:Arial,sans-serif;line-height:1.5">
            <div style="color:#1E3A8A;font-weight:900;font-size:17px;letter-spacing:.4px">{{ $f['seal'] }}</div>
            <div style="height:30px"></div>
            <div style="color:#1E3A8A;font-weight:900;font-size:14px;letter-spacing:1px">PROPRIETOR</div>
            <div style="font-family:'Hind Siliguri',sans-serif;font-size:14px">সুপারিশ করা হলো</div>
        </div>
    </div>
    <div style="margin-top:22px;display:grid;grid-template-columns:130px 1fr;row-gap:6px;max-width:460px">
        <span>স্বাক্ষর:</span><span style="border-bottom:1px dotted #333"></span>
        <span>নাম:</span><span style="{{ $val }}">{{ $f['name'] }}</span>
        <span>একাউন্ট নাম্বার:</span><span style="{{ $val }};letter-spacing:.5px">{{ $f['acno'] }}</span>
        <span>মোবাইল:</span><span style="{{ $val }}">{{ $f['mobile'] }}</span>
    </div>
</div>
