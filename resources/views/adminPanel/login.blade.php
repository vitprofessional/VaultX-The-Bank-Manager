@php($authTitle = $allemployee->count() > 0 ? 'লগইন' : 'প্রথম অ্যাডমিন তৈরি')
@include('adminPanel.partials.auth-shell-start')

          <div class="bm-auth-head">
            <span class="bm-auth-head-icon bm-c-attendance"><i class="fa-solid {{ $allemployee->count() > 0 ? 'fa-right-to-bracket' : 'fa-user-shield' }}" aria-hidden="true"></i></span>
            @if($allemployee->count() > 0)
              <h2>আবার স্বাগতম</h2>
              <p>আপনার লগইন আইডি ও পাসওয়ার্ড দিয়ে প্রবেশ করুন।</p>
            @else
              <h2>প্রথম সুপার অ্যাডমিন তৈরি</h2>
              <p>সফটওয়্যারে এখনো কোনো ইউজার নেই। প্রথম সুপার অ্যাডমিন অ্যাকাউন্টটি তৈরি করুন।</p>
            @endif
          </div>

          @if(session()->has('success'))
            <div class="alert alert-success" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> {{ session()->get('success') }}</div>
          @endif
          @if(session()->has('error'))
            <div class="alert alert-danger" role="alert"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> {{ session()->get('error') }}</div>
          @endif
          @if($errors->any())
            <div class="alert alert-danger" role="alert">
              @foreach($errors->all() as $validationError)
                <div>{{ $validationError }}</div>
              @endforeach
            </div>
          @endif

          @if($allemployee->count() > 0)
            <form action="{{ route('loginCalculas') }}" method="POST" class="bm-auth-form">
              @csrf
              <div class="bm-field">
                <label for="loginId">লগইন আইডি <small>Login ID</small></label>
                <div class="bm-input">
                  <i class="fa-solid fa-id-card" aria-hidden="true"></i>
                  <input type="text" id="loginId" name="loginId" value="{{ old('loginId') }}" placeholder="আপনার লগইন আইডি" autocomplete="username" autofocus required>
                </div>
              </div>

              <div class="bm-field">
                <label for="loginPass">পাসওয়ার্ড <small>Password</small></label>
                <div class="bm-input">
                  <i class="fa-solid fa-key" aria-hidden="true"></i>
                  <input type="password" id="loginPass" name="loginPass" placeholder="আপনার পাসওয়ার্ড" autocomplete="current-password" required>
                  <button type="button" class="bm-eye" data-bm-toggle-password="loginPass" aria-label="পাসওয়ার্ড দেখুন" aria-pressed="false"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                </div>
              </div>

              <button class="bm-auth-submit" type="submit"><i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i> লগইন করুন</button>
            </form>

            <div class="bm-auth-alt">
              <span>স্টাফ হাজিরার জন্য?</span>
              <a href="{{ route('staffLogin') }}">স্টাফ লগইন <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            </div>
          @else
            <form action="{{ route('registerCalculas') }}" method="POST" class="bm-auth-form">
              @csrf
              <div class="bm-field">
                <label for="employeeName">নাম <small>Name</small></label>
                <div class="bm-input">
                  <i class="fa-solid fa-user" aria-hidden="true"></i>
                  <input type="text" id="employeeName" name="employeeName" value="{{ old('employeeName') }}" placeholder="পূর্ণ নাম" autocomplete="name" required>
                </div>
              </div>

              <div class="bm-field">
                <label for="employeeMail">ইমেইল <small>Email</small></label>
                <div class="bm-input">
                  <i class="fa-solid fa-envelope" aria-hidden="true"></i>
                  <input type="email" id="employeeMail" name="employeeMail" value="{{ old('employeeMail') }}" placeholder="ইমেইল ঠিকানা" autocomplete="email" required>
                </div>
              </div>

              <div class="bm-field">
                <label for="loginIdRegister">লগইন আইডি <small>Login ID</small></label>
                <div class="bm-input">
                  <i class="fa-solid fa-id-card" aria-hidden="true"></i>
                  <input type="text" id="loginIdRegister" name="loginId" value="{{ old('loginId') }}" placeholder="একটি লগইন আইডি দিন" autocomplete="username" required>
                </div>
              </div>

              <div class="bm-field">
                <label for="loginPassRegister">পাসওয়ার্ড <small>কমপক্ষে ৬ অক্ষর</small></label>
                <div class="bm-input">
                  <i class="fa-solid fa-lock" aria-hidden="true"></i>
                  <input type="password" id="loginPassRegister" name="loginPass" placeholder="একটি পাসওয়ার্ড দিন" autocomplete="new-password" minlength="6" required>
                  <button type="button" class="bm-eye" data-bm-toggle-password="loginPassRegister" aria-label="পাসওয়ার্ড দেখুন" aria-pressed="false"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                </div>
              </div>

              <button class="bm-auth-submit" type="submit"><i class="fa-solid fa-user-shield" aria-hidden="true"></i> সুপার অ্যাডমিন তৈরি করুন</button>
            </form>
          @endif

@include('adminPanel.partials.auth-shell-end')
