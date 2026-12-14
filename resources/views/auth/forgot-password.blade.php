@extends('auth.guest')

@section('title', __('main.company_portal.recover_password_title'))
@section('hero_kicker', __('main.company_portal.recover_password_kicker'))
@section('hero_title', __('main.company_portal.recover_password_hero'))
@section('hero_subtitle', __('main.company_portal.recover_password_hero_sub'))

@section('form')
    <div class="login-auth-divider">
        <span>{{ __('main.company_portal.recover_password_title') }}</span>
    </div>

    <form action="{{ route('login.forgot-password.send') }}" method="POST" class="form w-100" data-lock-submit>
        @csrf

        <div class="fv-row mb-6">
            <label for="email" class="form-label fw-semibold fs-7 mb-1">{{ __('main.company_portal.email') }}</label>
            <input type="email" name="email" id="email" value="{{ old('email') }}" required
                autocomplete="email"
                inputmode="email"
                placeholder="{{ __('main.company_portal.email_placeholder') }}"
                class="form-control form-control-solid @error('email') is-invalid @enderror" />
            <p class="login-auth-hint">{{ __('main.company_portal.recover_password_hint') }}</p>
            @error('email')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-grid">
            <button type="submit" class="btn btn-primary login-auth-submit" data-kt-indicator="off">
                <span class="indicator-label">{{ __('main.company_portal.send_reset_link') }}</span>
                <span class="indicator-progress">{{ __('main.company_portal.please_wait') }}
                    <span class="spinner-border spinner-border-sm align-middle ms-2" aria-hidden="true"></span>
                </span>
            </button>
        </div>

        <div class="login-auth-back">
            <a href="{{ route('login') }}" class="login-auth-field-link">{{ __('main.company_portal.back_to_login') }}</a>
        </div>
    </form>
@endsection
