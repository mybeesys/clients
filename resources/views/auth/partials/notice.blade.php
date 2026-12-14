@php
    $hasError = $errors->any() || filled(session('error'));
    $messages = $errors->any()
        ? $errors->all()
        : array_values(array_filter([session('error'), session('success')]));
@endphp
@if ($messages !== [])
    <div
        class="login-auth-notice login-auth-notice--{{ $hasError ? 'danger' : 'success' }} mb-4"
        role="{{ $hasError ? 'alert' : 'status' }}"
        aria-live="polite"
    >
        <div class="login-auth-notice__content">
            @foreach ($messages as $message)
                <p class="login-auth-notice__title mb-0">{{ $message }}</p>
            @endforeach
        </div>
    </div>
@endif
