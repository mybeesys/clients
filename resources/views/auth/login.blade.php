@extends('auth.guest')

@section('title', __('main.company_portal.sign_in'))

@section('form')
    <div class="login-auth-divider">
        <span>{{ __('main.company_portal.login_to_your_company') }}</span>
    </div>

    <form action="{{ route('login.store') }}" method="POST" class="form w-100" id="kt_sign_in_form" data-lock-submit novalidate>
        @csrf

        <div class="fv-row mb-6">
            <label for="company_code" class="form-label fw-semibold fs-7 mb-1">{{ __('main.company_portal.company_code') }}</label>
            <input type="text" name="company_code" id="company_code" value="{{ old('company_code') }}"
                inputmode="numeric"
                pattern="[0-9]{6}"
                maxlength="6"
                autocomplete="organization"
                placeholder="{{ __('main.company_portal.company_code_placeholder') }}"
                class="form-control form-control-solid @error('company_code') is-invalid @enderror" />
            @error('company_code')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
            <a href="{{ route('login.company-code') }}" class="login-auth-field-link d-inline-flex mt-2">
                {{ __('main.company_portal.forgot_company_code') }}
            </a>
        </div>

        <div class="fv-row mb-6">
            <label for="email" class="form-label fw-semibold fs-7 mb-1">{{ __('main.company_portal.email_or_user_name') }}</label>
            <input type="text" name="email" id="email" value="{{ old('email') }}" required
                autocomplete="username"
                placeholder="{{ __('main.company_portal.email_or_user_name') }}"
                class="form-control form-control-solid @error('email') is-invalid @enderror" />
            @error('email')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="fv-row mb-2">
            <div class="login-auth-label-row">
                <label for="password" class="form-label fw-semibold fs-7">{{ __('main.company_portal.password') }}</label>
                <a href="{{ route('login.forgot-password') }}" class="login-auth-field-link">
                    {{ __('main.company_portal.forgot_password') }}
                </a>
            </div>
            <div class="login-password-field position-relative">
                <input type="password" name="password" id="password" autocomplete="current-password" required
                    placeholder="{{ __('main.company_portal.password') }}"
                    class="form-control form-control-solid @error('password') is-invalid @enderror" />
                <button type="button" class="login-password-toggle" data-password-toggle="password"
                    aria-pressed="false"
                    data-label-show="{{ __('main.company_portal.show_password') }}"
                    data-label-hide="{{ __('main.company_portal.hide_password') }}"
                    aria-label="{{ __('main.company_portal.show_password') }}"
                    title="{{ __('main.company_portal.show_password') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                </button>
            </div>
            @error('password')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="login-auth-actions">
            <div class="form-check form-check-custom form-check-solid">
                <input class="form-check-input" type="checkbox" name="remember" id="login_remember" value="1"
                    @checked(old('remember')) />
                <label class="form-check-label" for="login_remember">{{ __('main.company_portal.remember_me') }}</label>
            </div>
        </div>

        <div class="d-grid">
            <button type="submit" id="kt_sign_in_submit" class="btn btn-primary login-auth-submit" data-kt-indicator="off">
                <span class="indicator-label">{{ __('main.company_portal.sign_in') }}</span>
                <span class="indicator-progress">{{ __('main.company_portal.please_wait') }}
                    <span class="spinner-border spinner-border-sm align-middle ms-2" aria-hidden="true"></span>
                </span>
            </button>
        </div>

        <div class="login-auth-register">
            {{ __('main.company_portal.no_account') }}
            <a href="{{ route('filament.admin.auth.register') }}">{{ __('main.company_portal.create_account') }}</a>
        </div>
    </form>
@endsection
