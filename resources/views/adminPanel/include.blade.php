<!doctype html>
<html lang="bn">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('calculasTitle') | Bank Manager</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <script src="https://kit.fontawesome.com/32dcd4a478.js" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="{{ asset('public/css/calculas.css') }}?v={{ @filemtime(public_path('css/calculas.css')) }}">
    <link rel="stylesheet" href="{{ asset('public/css/bm-modern.css') }}?v={{ @filemtime(public_path('css/bm-modern.css')) }}">
    @stack('styles')
  </head>
  <body class="calculas-app bm-modern">
    @php
        $bmModules = \App\Support\ModuleRegistry::modules();
        $bmLocation = \App\Support\ModuleRegistry::locate(\Illuminate\Support\Facades\Route::currentRouteName());
        $bmIsHome = request()->routeIs('home');
        $bmOutletName = $serverData->business_name ?? null;
        $bmOutletName = $bmOutletName ?: 'Bank Manager';
        $bmLogo = !empty($serverData?->bank_logo) ? asset('public/upload/logos/' . $serverData->bank_logo) : null;
        $bmRoleNames = [1 => 'Super Admin', 2 => 'General Admin', 3 => 'Manager', 4 => 'Cashier'];
        $bmRole = $bmRoleNames[(int) ($employee->profileType ?? 0)] ?? '';
        $bmInitial = mb_strtoupper(mb_substr(trim($employee->name ?? 'U'), 0, 1));
    @endphp
    <a class="bm-skip-link" href="#main-content">মূল অংশে যান</a>

    <header class="bm-topbar noprint">
        <div class="bm-topbar-inner">
            <a class="bm-brand" href="{{ route('home') }}">
                @if($bmLogo)
                    <img src="{{ $bmLogo }}" alt="" width="40" height="40">
                @else
                    <span class="bm-brand-mark"><i class="fa-solid fa-building-columns" aria-hidden="true"></i></span>
                @endif
                <span class="bm-brand-copy">
                    <span class="bm-brand-name">{{ $bmOutletName }}</span>
                    <span class="bm-brand-sub">Bank Manager</span>
                </span>
            </a>

            <div class="bm-menu-search" data-bm-search>
                <label for="bmMenuSearch" class="visually-hidden">মেনু খুঁজুন</label>
                <i class="fa-solid fa-magnifying-glass bm-search-icon" aria-hidden="true"></i>
                <input id="bmMenuSearch" type="search" placeholder="মেনু খুঁজুন (Ctrl+K)" autocomplete="off" aria-controls="bmMenuResults" aria-expanded="false">
                <nav id="bmMenuResults" class="bm-menu-results" aria-label="মেনু খোঁজার ফলাফল" hidden>
                    @foreach($bmModules as $module)
                        @foreach($module['items'] as $item)
                            <a href="{{ route($item['route']) }}" data-search-text="{{ $module['label'] }} {{ $item['label'] }} {{ $item['hint'] }}">
                                <span class="bm-result-icon bm-c-{{ $item['palette'] }}"><i class="fa-solid {{ $item['icon'] }}" aria-hidden="true"></i></span>
                                <span><strong>{{ $item['label'] }}</strong><small>{{ $module['label'] }} · {{ $item['hint'] }}</small></span>
                            </a>
                        @endforeach
                    @endforeach
                    <p data-bm-search-empty hidden>কোনো মেনু পাওয়া যায়নি</p>
                </nav>
            </div>

            <div class="bm-topbar-actions">
                <div class="dropdown">
                    <button type="button" class="bm-user-pill" data-bs-toggle="dropdown" aria-expanded="false" aria-label="অ্যাকাউন্ট মেনু খুলুন">
                        <span class="bm-user-avatar" aria-hidden="true">{{ $bmInitial }}</span>
                        <span class="bm-user-copy">
                            <span class="bm-user-name">{{ $employee->name ?? 'User' }}</span>
                            <span class="bm-user-role">{{ $bmRole }}</span>
                        </span>
                        <i class="fa-solid fa-chevron-down bm-user-chevron" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end bm-account-dropdown">
                        <li><a class="dropdown-item" href="{{ route('userProfile') }}"><i class="fa-solid fa-id-badge" aria-hidden="true"></i> প্রোফাইল</a></li>
                        <li><a class="dropdown-item" href="{{ route('changeUserPass') }}"><i class="fa-solid fa-key" aria-hidden="true"></i> পাসওয়ার্ড পরিবর্তন</a></li>
                        @if(Session::has('superAdmin') || Session::has('generalAdmin') || Session::has('manager'))
                            <li><a class="dropdown-item" href="{{ route('serverConfig') }}"><i class="fa-solid fa-sliders" aria-hidden="true"></i> আউটলেট সেটিংস</a></li>
                        @endif
                        @if(Session::has('superAdmin'))
                            <li><a class="dropdown-item" href="{{ route('auditLog') }}"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> অডিট লগ</a></li>
                        @endif
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="{{ route('logoutCalculas') }}"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> লগআউট</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </header>

    <div class="bm-context-strip noprint">
        <div class="bm-context-inner">
            @if($bmIsHome)
                <h1 class="bm-greeting">
                    {{ \App\Support\BnFormat::greeting() }}, {{ $employee->name ?? '' }}
                    <span>· {{ \App\Support\BnFormat::date() }}@if($bmRole) · {{ $bmRole }}@endif</span>
                </h1>
            @else
                <nav class="bm-breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}" class="bm-bc-home"><i class="fa-solid fa-house" aria-hidden="true"></i><span class="visually-hidden">হোম</span></a>
                    @if($bmLocation)
                        <span class="bm-bc-sep" aria-hidden="true"><i class="fa-solid fa-chevron-right"></i></span>
                        @if($bmLocation['item']['label'] === $bmLocation['module']['label'])
                            <span aria-current="page">{{ $bmLocation['item']['label'] }}</span>
                        @else
                            <a href="{{ route('module', $bmLocation['module']['slug']) }}">{{ $bmLocation['module']['label'] }}</a>
                            <span class="bm-bc-sep" aria-hidden="true"><i class="fa-solid fa-chevron-right"></i></span>
                            <span aria-current="page">{{ $bmLocation['item']['label'] }}</span>
                        @endif
                    @else
                        <span class="bm-bc-sep" aria-hidden="true"><i class="fa-solid fa-chevron-right"></i></span>
                        <span aria-current="page">@yield('calculasTitle')</span>
                    @endif
                </nav>
            @endif
        </div>
    </div>

    <main class="bm-main app-content" id="main-content" tabindex="-1">
        @if($errors->any())
            <div class="alert alert-danger noprint">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span>
                    @foreach($errors->all() as $validationError)
                        <div>{{ $validationError }}</div>
                    @endforeach
                </span>
            </div>
        @endif
        @yield('calculasBody')
    </main>

    <footer class="bm-footer noprint">
        <div class="bm-footer-inner">
            <span>© {{ date('Y') }} Virtual IT Professional</span>
            <span>Bank Manager — Agent Banking Manager</span>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            // Initialize DataTables for all tables with datatable class
            $('.datatable').DataTable({
                pageLength: 10,
                lengthMenu: [[5, 10, 25, 50, 100], [5, 10, 25, 50, 100]],
                language: {
                    search: "খুঁজুন:",
                    lengthMenu: "প্রতি পেজে _MENU_ টি",
                    info: "মোট _TOTAL_ টির মধ্যে _START_–_END_",
                    infoEmpty: "কোনো তথ্য নেই",
                    infoFiltered: "(মোট _MAX_ টি থেকে)",
                    zeroRecords: "মিলে এমন কিছু পাওয়া যায়নি",
                    emptyTable: "কোনো তথ্য নেই",
                    paginate: {
                        first: "প্রথম",
                        last: "শেষ",
                        next: "পরের",
                        previous: "আগের"
                    }
                },
                dom: '<"row mb-3"<"col-md-6"l><"col-md-6"f>>rtip'
            });
        });
    </script>
    <script>
        // data-method="post" লিংক ক্লিক করলে CSRF টোকেনসহ POST ফর্ম পাঠানো (ডিলিট ইত্যাদির জন্য)
        document.addEventListener('click', function (event) {
            var link = event.target.closest('a[data-method]');
            if (!link || event.defaultPrevented) {
                return;
            }
            event.preventDefault();
            var form = document.createElement('form');
            form.method = 'POST';
            form.action = link.getAttribute('href');
            form.style.display = 'none';
            var token = document.createElement('input');
            token.type = 'hidden';
            token.name = '_token';
            token.value = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            form.appendChild(token);
            document.body.appendChild(form);
            form.submit();
        });

        // মেনু সার্চ (Ctrl+K)
        (function () {
            var box = document.querySelector('[data-bm-search]');
            if (!box) { return; }
            var input = box.querySelector('input');
            var results = box.querySelector('.bm-menu-results');
            var links = Array.prototype.slice.call(results.querySelectorAll('a'));
            var empty = results.querySelector('[data-bm-search-empty]');
            var active = -1;

            function visible() { return links.filter(function (a) { return !a.hidden; }); }
            function setActive(i) {
                var list = visible();
                links.forEach(function (a) { a.classList.remove('is-active'); });
                if (!list.length) { active = -1; return; }
                active = (i + list.length) % list.length;
                list[active].classList.add('is-active');
                list[active].scrollIntoView({ block: 'nearest' });
            }
            function filter() {
                var q = input.value.trim().toLowerCase();
                links.forEach(function (a) { a.hidden = q !== '' && a.getAttribute('data-search-text').toLowerCase().indexOf(q) === -1; });
                empty.hidden = visible().length > 0;
                results.hidden = false;
                input.setAttribute('aria-expanded', 'true');
                setActive(0);
            }
            function close() { results.hidden = true; input.setAttribute('aria-expanded', 'false'); }

            input.addEventListener('focus', filter);
            input.addEventListener('input', filter);
            input.addEventListener('keydown', function (e) {
                if (e.key === 'ArrowDown') { e.preventDefault(); setActive(active + 1); }
                else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(active - 1); }
                else if (e.key === 'Enter') { var list = visible(); if (list[active]) { e.preventDefault(); window.location = list[active].href; } }
                else if (e.key === 'Escape') { close(); input.blur(); }
            });
            document.addEventListener('click', function (e) { if (!box.contains(e.target)) { close(); } });
            document.addEventListener('keydown', function (e) {
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); input.focus(); input.select(); }
            });
        })();
    </script>
    @stack('scripts')
  </body>
</html>
