@extends('auth.guest')

@section('title', __('main.company_portal.reset_hero'))
@section('hero_kicker', __('main.company_portal.recover_password_kicker'))
@section('hero_title', __('main.company_portal.reset_hero'))
@section('hero_subtitle')
    {{ $valid
        ? __('main.company_portal.reset_hero_sub', ['company' => $companyName])
        : __('main.company_portal.reset_invalid') }}
@endsection

@section('form')
    <div class="login-auth-divider">
        <span>{{ __('main.company_portal.reset_hero') }}</span>
    </div>

    @if ($valid)
        <form action="{{ route('login.reset-password.store', ['token' => $token]) }}" method="POST" class="form w-100" data-lock-submit>
            @csrf

            <div class="fv-row mb-6">
                <label for="password" class="form-label fw-semibold fs-7 mb-1">{{ __('main.company_portal.new_password') }}</label>
                <div class="login-password-field position-relative">
                    <input type="password" name="password" id="password" autocomplete="new-password" required minlength="8"
                        class="form-control form-control-solid @error('password') is-invalid @enderror" />
                    <button type="button" class="login-password-toggle" data-password-toggle="password"
                        aria-pressed="false"
                        data-label-show="{{ __('main.company_portal.show_password') }}"
                        data-label-hide="{{ __('main.company_portal.hide_password') }}"
                        aria-label="{{ __('main.company_portal.show_password') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </button>
                </div>
                <p class="login-auth-hint">{{ __('main.company_portal.password_hint') }}</p>
            </div>

            <div class="fv-row mb-6">
                <label for="password_confirmation" class="form-label fw-semibold fs-7 mb-1">{{ __('main.company_portal.confirm_password') }}</label>
                <div class="login-password-field position-relative">
                    <input type="password" name="password_confirmation" id="password_confirmation" autocomplete="new-password" required minlength="8"
                        class="form-control form-control-solid" />
                    <button type="button" class="login-password-toggle" data-password-toggle="password_confirmation"
                        aria-pressed="false"
                        data-label-show="{{ __('main.company_portal.show_password') }}"
                        data-label-hide="{{ __('main.company_portal.hide_password') }}"
                        aria-label="{{ __('main.company_portal.show_password') }}">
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

            <div class="d-grid">
                <button type="submit" class="btn btn-primary login-auth-submit" data-kt-indicator="off">
                    <span class="indicator-label">{{ __('main.company_portal.save_password') }}</span>
                    <span class="indicator-progress">{{ __('main.company_portal.please_wait') }}
                        <span class="spinner-border spinner-border-sm align-middle ms-2" aria-hidden="true"></span>
                    </span>
                </button>
            </div>
        </form>
    @else
        <div class="d-grid">
            <a href="{{ route('login.forgot-password') }}" class="btn btn-primary login-auth-submit">
                {{ __('main.company_portal.request_new_link') }}
            </a>
        </div>
    @endif

    <div class="login-auth-back">
        <a href="{{ route('login') }}" class="login-auth-field-link">{{ __('main.company_portal.back_to_login') }}</a>
    </div>
@endsection
