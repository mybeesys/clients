<!DOCTYPE html>
@php
    $local = app()->getLocale();
    $dir = $local === 'ar' ? 'rtl' : 'ltr';
    $switchLocale = $local === 'ar' ? 'en' : 'ar';
@endphp
<html lang="{{ $local }}" dir="{{ $dir }}">

<head>
    <title>@yield('title', __('main.company_portal.sign_in')) — My Bee</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="color-scheme" content="light" />
    <link rel="icon" href="{{ asset('images/brand/mybee-mark.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    @include('auth.partials.guest-auth-styles')
</head>

<body class="app-blank login-auth-page" data-bs-theme="light">
    <div id="initial-loader" class="page-loader">
        <span class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading...</span>
        </span>
    </div>

    <div class="login-auth-wrap">
        <div class="login-auth-card">
            <div class="row g-0 align-items-stretch">
                <div class="col-12 col-lg-6 login-auth-panel login-auth-panel--brand">
                    <a href="{{ url('/') }}" class="login-auth-logo text-decoration-none d-inline-block" aria-label="My Bee">
                        <img src="{{ asset('images/brand/mybee-lockup.png') }}" alt="My Bee" />
                    </a>
                    @include('auth.partials.product-switch')
                    <span class="login-auth-tenant">@yield('hero_kicker', __('main.wizard.register_tagline'))</span>
                    <h1 class="login-auth-title">@yield('hero_title', __('main.company_portal.login_hero_title'))</h1>
                    <p class="login-auth-sub">@yield('hero_subtitle', __('main.company_portal.login_hero_subtitle'))</p>

                    <div class="login-auth-aside-footer">
                        <a
                            href="{{ route('set_locale', ['locale' => $switchLocale, 'redirect' => url()->full()]) }}"
                            class="login-lang-toggle"
                            aria-label="{{ $switchLocale === 'ar' ? 'العربية' : 'English' }}"
                        >
                            @if ($switchLocale === 'ar')
                                <img src="{{ asset('assets/media/flags/saudi-arabia.svg') }}" alt="" />
                                <span>العربية</span>
                            @else
                                <img src="{{ asset('assets/media/flags/united-states.svg') }}" alt="" />
                                <span>English</span>
                            @endif
                        </a>
                    </div>
                </div>

                <div class="col-12 col-lg-6 login-auth-panel login-auth-panel--form">
                    @include('auth.partials.notice')
                    @yield('form')
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var loader = document.getElementById('initial-loader');
            if (loader) {
                loader.classList.add('login-loader--hide');
                setTimeout(function () { loader.style.display = 'none'; }, 300);
            }

            document.querySelectorAll('[data-password-toggle]').forEach(function (btn) {
                var input = document.getElementById(btn.getAttribute('data-password-toggle'));
                if (!input) return;
                btn.addEventListener('click', function () {
                    var show = input.getAttribute('type') === 'password';
                    input.setAttribute('type', show ? 'text' : 'password');
                    btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                    btn.setAttribute('aria-label', show
                        ? btn.getAttribute('data-label-hide')
                        : btn.getAttribute('data-label-show'));
                });
            });

            document.querySelectorAll('form[data-lock-submit]').forEach(function (form) {
                form.addEventListener('submit', function () {
                    var submit = form.querySelector('[type="submit"]');
                    if (!submit || submit.getAttribute('data-kt-indicator') === 'on') return;
                    submit.setAttribute('data-kt-indicator', 'on');
                    submit.setAttribute('disabled', 'disabled');
                });
            });
        });
    </script>
</body>

</html>
