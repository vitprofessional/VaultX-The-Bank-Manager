@php
    $authTitle = 'স্টাফ লগইন';
    $authBadge = 'শুধু অফিসের কম্পিউটার থেকে';
    $authHeading = 'কর্মী প্যানেল';
    $authTagline = 'অফিসে এসে এক ক্লিকে হাজিরা দিন, যাওয়ার সময় আরেক ক্লিক। সময় নিজে থেকে বসে যায়।';
    $authFeatures = [
        ['bm-c-finance', 'fa-clock', 'আসা-যাওয়ার হাজিরা', 'অফিসের ঘড়ি অনুযায়ী সময় বসে'],
        ['bm-c-student', 'fa-calendar-days', 'নিজের মাসের হিসাব', 'কত দিন উপস্থিত, দেরি, ছুটি'],
        ['bm-c-staff', 'fa-user', 'নিজের প্রোফাইল', 'মোবাইল ও ইমেইল ঠিক রাখুন'],
    ];
@endphp
@include('adminPanel.partials.auth-shell-start')

          <div class="bm-auth-head">
            <span class="bm-auth-head-icon bm-c-staff"><i class="fa-solid fa-user-clock" aria-hidden="true"></i></span>
            <h2>স্টাফ লগইন</h2>
            <p>কর্মী কোড ও পাসওয়ার্ড দিয়ে প্রবেশ করুন।</p>
          </div>

          <div class="bm-auth-note">
            <i class="fa-solid fa-desktop" aria-hidden="true"></i>
            <span>প্রথম লগইনে এই কম্পিউটার আপনার অ্যাকাউন্টের সাথে যুক্ত হবে। অন্য কম্পিউটার থেকে লগইন করতে হলে অ্যাডমিনকে বলুন।</span>
          </div>

          @if($errors->any())
            <div class="alert alert-danger" role="alert">@foreach($errors->all() as $validationError)<div>{{ $validationError }}</div>@endforeach</div>
          @endif
          @if(session()->has('error'))
            <div class="alert alert-danger" role="alert"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> {{ session('error') }}</div>
          @endif
          @if(session()->has('success'))
            <div class="alert alert-success" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> {{ session('success') }}</div>
          @endif

          <form method="POST" action="{{ route('staffLoginSubmit') }}" id="staffLoginForm" class="bm-auth-form">
            @csrf
            <input type="hidden" name="device_fingerprint" id="deviceFingerprint">
            <input type="hidden" name="device_token" id="deviceToken">

            <div class="bm-field">
              <label for="employeeCode">কর্মী কোড <small>Employee Code</small></label>
              <div class="bm-input">
                <i class="fa-solid fa-id-badge" aria-hidden="true"></i>
                <input type="text" id="employeeCode" name="employee_code" value="{{ old('employee_code') }}" placeholder="যেমন EMP-2026002" autocomplete="username" autofocus required>
              </div>
            </div>
            <div class="bm-field">
              <label for="staffPassword">পাসওয়ার্ড <small>Password</small></label>
              <div class="bm-input">
                <i class="fa-solid fa-key" aria-hidden="true"></i>
                <input type="password" id="staffPassword" name="password" placeholder="আপনার পাসওয়ার্ড" autocomplete="current-password" required>
                <button type="button" class="bm-eye" data-bm-toggle-password="staffPassword" aria-label="পাসওয়ার্ড দেখুন" aria-pressed="false"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
              </div>
            </div>
            <button type="submit" class="bm-auth-submit bm-auth-submit-staff"><i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i> লগইন করুন</button>
          </form>

          <div class="bm-auth-alt">
            <span>অ্যাডমিন বা ক্যাশিয়ার?</span>
            <a href="{{ route('calculasLogin') }}">অ্যাডমিন লগইন <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
          </div>

@push('authScripts')
    <script>
        (function () {
            const source = [
                navigator.userAgent || '',
                navigator.platform || '',
                navigator.language || '',
                String(navigator.hardwareConcurrency || ''),
                String(screen.width || ''),
                String(screen.height || ''),
                String(screen.colorDepth || ''),
                Intl.DateTimeFormat().resolvedOptions().timeZone || ''
            ].join('|');

            function hashString(str) {
                let hash = 0;
                for (let i = 0; i < str.length; i++) {
                    hash = ((hash << 5) - hash) + str.charCodeAt(i);
                    hash |= 0;
                }
                return 'pc_' + Math.abs(hash).toString(16);
            }

            const input = document.getElementById('deviceFingerprint');
            if (input) {
                input.value = hashString(source); // শুধু পুরনো যুক্ততা নতুন পদ্ধতিতে তোলার জন্য
            }

            // স্থায়ী কম্পিউটার-টোকেন: একবার তৈরি হয়ে ব্রাউজারে থাকে, আপডেট/জুম/রেজোলিউশনে বদলায় না
            const KEY = 'bm_device_token';
            const valid = (t) => typeof t === 'string' && /^dv_[a-f0-9]{32}$/.test(t);
            let token = null;
            try { token = localStorage.getItem(KEY); } catch (e) {}
            const fromServer = @json($deviceCookie ?? null);
            if (valid(fromServer)) { token = fromServer; }
            if (!valid(token)) {
                const bytes = new Uint8Array(16);
                (window.crypto || window.msCrypto).getRandomValues(bytes);
                token = 'dv_' + Array.from(bytes, (b) => b.toString(16).padStart(2, '0')).join('');
            }
            try { localStorage.setItem(KEY, token); } catch (e) {}
            const tokenInput = document.getElementById('deviceToken');
            if (tokenInput) { tokenInput.value = token; }
        })();
    </script>
@endpush
@include('adminPanel.partials.auth-shell-end')
