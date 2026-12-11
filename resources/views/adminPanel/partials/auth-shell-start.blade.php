@php
    // লগইনের আগে সেশন থাকে না, তাই আউটলেটের তথ্য এখানেই পড়া হয়
    $authOutlet = \Illuminate\Support\Facades\Schema::hasTable('server_configs') ? \App\Models\ServerConfig::first() : null;
    $authOutletName = $authOutlet?->business_name ?: 'Bank Manager';
    $authBankName = $authOutlet?->bank_name;
    $authLogo = !empty($authOutlet?->bank_logo) ? asset('public/upload/logos/' . $authOutlet->bank_logo) : null;
@endphp
<!doctype html>
<html lang="bn">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $authTitle ?? 'লগইন' }} | Bank Manager</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://kit.fontawesome.com/32dcd4a478.js" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="{{ asset('public/css/bm-modern.css') }}?v={{ @filemtime(public_path('css/bm-modern.css')) }}">
  </head>
  <body class="bm-modern bm-auth-body">
    <main class="bm-auth">
      <section class="bm-auth-brand" aria-label="Bank Manager">
        <div class="bm-auth-brand-top">
          @if($authLogo)
            <img src="{{ $authLogo }}" alt="" width="48" height="48" class="bm-auth-logo">
          @else
            <span class="bm-auth-mark"><i class="fa-solid fa-building-columns" aria-hidden="true"></i></span>
          @endif
          <div>
            <div class="bm-auth-outlet">{{ $authOutletName }}</div>
            <div class="bm-auth-bank">{{ $authBankName ?: 'এজেন্ট ব্যাংকিং আউটলেট' }}</div>
          </div>
        </div>

        <div class="bm-auth-copy">
          <span class="bm-auth-badge"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> {{ $authBadge ?? 'নিরাপদ অভ্যন্তরীণ প্যানেল' }}</span>
          <h1>{{ $authHeading ?? 'Bank Manager' }}</h1>
          <p>{{ $authTagline ?? 'দৈনিক নগদ হিসাব, জমা-উত্তোলন, কাস্টমার অ্যাকাউন্ট, রিপোর্ট ও কর্মী ব্যবস্থাপনা — এক জায়গায়।' }}</p>
        </div>

        @php
          $authFeatureList = $authFeatures ?? [
              ['bm-c-finance', 'fa-wallet', 'দৈনিক হিসাব', 'ওপেনিং থেকে দিন ক্লোজ পর্যন্ত'],
              ['bm-c-student', 'fa-users', 'কাস্টমার অ্যাকাউন্ট', 'খোলা, তালিকা ও প্রিন্ট'],
              ['bm-c-staff', 'fa-clock-rotate-left', 'অডিট লগ', 'প্রতিটা পরিবর্তনের রেকর্ড'],
          ];
        @endphp
        <ul class="bm-auth-features">
          @foreach($authFeatureList as [$fc, $fi, $ft, $fs])
            <li class="{{ $fc }}"><span class="bm-auth-feature-icon"><i class="fa-solid {{ $fi }}" aria-hidden="true"></i></span><span><strong>{{ $ft }}</strong><small>{{ $fs }}</small></span></li>
          @endforeach
        </ul>

        <p class="bm-auth-credit">© {{ date('Y') }} Virtual IT Professional</p>
      </section>

      <section class="bm-auth-panel">
        <div class="bm-auth-card">
