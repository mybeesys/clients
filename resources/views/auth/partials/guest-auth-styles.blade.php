<style>
    :root {
        --login-glass: #f7f7f8;
        --login-glass-edge: #e8e8ea;
        --login-glass-shadow: 0 28px 60px -18px rgba(15, 23, 42, 0.28);
        --login-text: #0f172a;
        --login-muted: #64748b;
        --login-accent: #ebb81e;
        --login-accent-soft: rgba(235, 184, 30, 0.14);
        --login-topbar: #ebb81e;
    }

    [data-bs-theme="dark"] {
        --login-glass: #f7f7f8;
        --login-glass-edge: #e8e8ea;
        --login-glass-shadow: 0 28px 60px -18px rgba(15, 23, 42, 0.28);
        --login-text: #0f172a;
        --login-muted: #64748b;
        --login-accent: #ebb81e;
        --login-accent-soft: rgba(235, 184, 30, 0.14);
    }

    .login-auth-page {
        --bs-body-font-family: "Cairo", sans-serif;
        --bs-font-sans-serif: "Cairo", sans-serif;
        min-height: 100vh;
        position: relative;
        overflow-x: hidden;
        color: var(--login-text);
        font-family: "Cairo", sans-serif;
        background-color: #0f172a;
        background-image: linear-gradient(180deg, rgba(15, 23, 42, 0.45) 0%, rgba(15, 23, 42, 0.72) 100%),
            url('{{ asset('assets/media/auth/bg4.jpg') }}');
        background-size: cover;
        background-position: center;
        background-attachment: fixed;
        background-repeat: no-repeat;
    }

    [data-bs-theme="dark"] .login-auth-page {
        background-image: linear-gradient(180deg, rgba(15, 23, 42, 0.55) 0%, rgba(15, 23, 42, 0.82) 100%),
            url('{{ asset('assets/media/auth/bg4-dark.jpg') }}');
    }

    [data-bs-theme="light"] .login-auth-page {
        background-color: #e2e8f0;
        background-image: linear-gradient(180deg, rgba(248, 250, 252, 0.82) 0%, rgba(241, 245, 249, 0.92) 100%),
            url('{{ asset('assets/media/auth/bg4.jpg') }}');
    }

    .login-auth-wrap {
        position: relative;
        z-index: 1;
        min-height: 100vh;
        min-height: 100dvh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: clamp(0.75rem, 2.2vh, 1.35rem) clamp(1rem, 3vw, 2rem);
        box-sizing: border-box;
    }

    .login-auth-card {
        width: 100%;
        max-width: 1040px;
        border-radius: 1.25rem;
        background: #f7f7f8;
        border: 1px solid var(--login-glass-edge);
        border-top: 4px solid var(--login-topbar);
        box-shadow: var(--login-glass-shadow);
        overflow: visible;
    }

    .login-auth-card--solo {
        max-width: 440px;
        margin-inline: auto;
    }

    .login-auth-card--solo .login-auth-logo img {
        width: auto;
        height: 92px;
        max-height: 92px;
    }

    .login-auth-panel {
        padding: clamp(1.25rem, 2.8vh, 1.85rem) clamp(1.35rem, 2.6vw, 2.25rem);
    }

    .login-auth-panel--solo {
        text-align: center;
    }

    .login-auth-panel--solo .login-auth-title {
        margin-top: 0.75rem;
    }

    .login-auth-lang-row {
        display: flex;
        justify-content: center;
        margin-bottom: 1.25rem;
    }

    .login-auth-panel--brand {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        justify-content: center;
        min-height: 100%;
        border-bottom: 1px solid rgba(148, 163, 184, 0.22);
    }

    @media (min-width: 992px) {
        .login-auth-panel--brand {
            border-bottom: 0;
            border-inline-end: 1px solid rgba(148, 163, 184, 0.22);
        }
    }

    .login-auth-logo {
        display: block;
        line-height: 0;
        margin-bottom: 1rem;
    }

    .login-auth-logo img {
        width: auto;
        height: 142px;
        max-width: min(240px, 72vw);
        max-height: 142px;
        object-fit: contain;
    }

    .login-auth-tenant {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        margin-top: 0.95rem;
        padding: 0.35rem 0.9rem;
        border-radius: 999px;
        font-size: 0.88rem;
        font-weight: 700;
        letter-spacing: -0.01em;
        text-transform: none;
        color: var(--login-accent);
        background: var(--login-accent-soft);
        max-width: min(100%, 18rem);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .login-auth-title {
        font-size: clamp(1.35rem, 3.2vw, 1.85rem);
        font-weight: 800;
        letter-spacing: -0.03em;
        line-height: 1.25;
        margin: 1.3rem 0 0;
        color: var(--login-text);
    }

    .login-auth-sub {
        margin: 0.5rem 0 0;
        font-size: 0.95rem;
        color: var(--login-muted);
        line-height: 1.6;
        max-width: 26rem;
    }

    .login-auth-aside-footer {
        margin-top: 1.5rem;
        padding-top: 0;
        width: 100%;
        max-width: 22rem;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 1rem;
    }

    .login-auth-links {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: center;
        gap: 0.75rem 1.25rem;
        font-size: 0.9rem;
        font-weight: 600;
    }

    .login-auth-panel--form {
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .login-auth-page .mb-6 {
        margin-bottom: 1.15rem !important;
    }

    .login-auth-divider {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        margin: 0 0 1.15rem;
        color: var(--login-muted);
        font-size: 0.78rem;
        font-weight: 600;
    }

    .login-auth-divider::before,
    .login-auth-divider::after {
        content: '';
        flex: 1;
        height: 1px;
        background: linear-gradient(90deg, transparent, rgba(148, 163, 184, 0.4), transparent);
    }

    .login-password-field .form-control {
        padding-inline-end: 3rem;
    }

    .login-password-toggle {
        position: absolute;
        inset-inline-end: 0.45rem;
        top: 50%;
        transform: translateY(-50%);
        border: none;
        background: transparent;
        color: #a8a29e;
        width: 2.35rem;
        height: 2.35rem;
        border-radius: 0.6rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: color 0.15s ease, background 0.15s ease;
    }

    .login-password-toggle:hover {
        color: var(--login-accent);
        background: var(--login-accent-soft);
    }

    .login-password-toggle svg,
    .login-password-toggle .ki-outline {
        width: 1.15rem;
        height: 1.15rem;
        font-size: 1.15rem;
        line-height: 1;
    }

    .login-lang-toggle {
        display: inline-flex;
        align-items: center;
        gap: 0.55rem;
        padding: 0.55rem 1rem;
        border-radius: 999px;
        border: 1px solid var(--login-glass-edge);
        background: #fff;
        color: var(--login-text);
        font-size: 0.9rem;
        font-weight: 700;
        text-decoration: none;
        box-shadow: 0 8px 18px -14px rgba(15, 23, 42, 0.35);
        transition: border-color 0.15s ease, color 0.15s ease, transform 0.15s ease;
    }

    .login-lang-toggle:hover {
        border-color: rgba(235, 184, 30, 0.45);
        color: var(--login-accent);
        transform: translateY(-1px);
    }

    .login-lang-toggle img {
        width: 20px;
        height: 20px;
        border-radius: 999px;
        object-fit: cover;
    }

    .login-auth-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin: 1.15rem 0 1.15rem;
    }

    .login-auth-notice {
        display: flex;
        align-items: flex-start;
        gap: 0.85rem;
        padding: 0.95rem 1rem;
        border-radius: 0.85rem;
        border: 1px solid transparent;
        background: rgba(255, 255, 255, 0.72);
        box-shadow: 0 10px 24px -16px rgba(15, 23, 42, 0.35);
    }

    [data-bs-theme="dark"] .login-auth-notice {
        background: rgba(15, 23, 42, 0.55);
    }

    .login-auth-notice--warning {
        border-color: rgba(245, 158, 11, 0.35);
        background: linear-gradient(135deg, rgba(255, 251, 235, 0.95) 0%, rgba(255, 247, 237, 0.92) 100%);
    }

    [data-bs-theme="dark"] .login-auth-notice--warning {
        border-color: rgba(245, 158, 11, 0.28);
        background: linear-gradient(135deg, rgba(120, 53, 15, 0.35) 0%, rgba(69, 26, 3, 0.28) 100%);
    }

    .login-auth-notice--danger {
        border-color: rgba(239, 68, 68, 0.28);
        background: linear-gradient(135deg, rgba(254, 242, 242, 0.95) 0%, rgba(255, 241, 242, 0.92) 100%);
    }

    [data-bs-theme="dark"] .login-auth-notice--danger {
        border-color: rgba(239, 68, 68, 0.24);
        background: linear-gradient(135deg, rgba(127, 29, 29, 0.35) 0%, rgba(69, 10, 10, 0.28) 100%);
    }

    .login-auth-notice__icon {
        flex-shrink: 0;
        width: 2.35rem;
        height: 2.35rem;
        border-radius: 0.7rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
    }

    .login-auth-notice--warning .login-auth-notice__icon {
        color: #b45309;
        background: rgba(245, 158, 11, 0.14);
    }

    .login-auth-notice--danger .login-auth-notice__icon {
        color: #b91c1c;
        background: rgba(239, 68, 68, 0.12);
    }

    .login-auth-notice__content {
        min-width: 0;
    }

    .login-auth-notice__title {
        margin: 0 0 0.25rem;
        font-size: 0.92rem;
        font-weight: 700;
        color: var(--login-text);
        line-height: 1.35;
    }

    .login-auth-notice__message,
    .login-auth-notice__hint {
        margin: 0;
        font-size: 0.82rem;
        line-height: 1.55;
        color: var(--login-muted);
    }

    .login-auth-notice__hint {
        margin-top: 0.55rem;
        padding-top: 0.55rem;
        border-top: 1px dashed rgba(100, 116, 139, 0.28);
    }

    .login-auth-actions .form-check {
        margin: 0;
        padding-inline-start: 0;
    }

    .login-auth-actions .form-check-input {
        width: 1.12rem;
        height: 1.12rem;
        cursor: pointer;
        border-radius: 0.35rem;
    }

    .login-auth-actions .form-check-label {
        cursor: pointer;
        font-weight: 600;
        font-size: 0.88rem;
        color: var(--login-text);
        padding-inline-start: 0.35rem;
    }

    .login-auth-submit {
        border-radius: 0.75rem;
        font-weight: 700;
        padding-block: 0.82rem;
        box-shadow: 0 10px 24px -10px rgba(235, 184, 30, 0.45);
    }

    #initial-loader {
        transition: opacity 0.28s ease;
    }

    #initial-loader.login-loader--hide {
        opacity: 0;
        pointer-events: none;
    }

    .login-auth-card .form-label {
        font-weight: 700;
        font-size: 0.86rem;
        margin-bottom: 0.42rem;
        color: #292524;
        line-height: 1.4;
    }

    .login-auth-page .btn,
    .login-auth-page .login-auth-submit {
        font-weight: 800;
        letter-spacing: 0;
    }

    .login-auth-card .alert {
        border-radius: 0.75rem;
    }

    .login-auth-page .btn-primary,
    .login-auth-page a.btn-primary,
    .login-auth-page a.btn-primary:hover,
    .login-auth-page a.btn-primary:focus {
        text-decoration: none;
    }

    .login-auth-page .btn-primary {
        --bs-btn-color: #1c1917;
        --bs-btn-bg: var(--login-accent);
        --bs-btn-border-color: var(--login-accent);
        --bs-btn-hover-color: #1c1917;
        --bs-btn-hover-bg: var(--login-accent);
        --bs-btn-hover-border-color: var(--login-accent);
        --bs-btn-focus-shadow-rgb: 235, 184, 30;
        --bs-btn-active-color: #1c1917;
        --bs-btn-active-bg: var(--login-accent);
        --bs-btn-active-border-color: var(--login-accent);
        --bs-btn-disabled-color: #1c1917;
        --bs-btn-disabled-bg: var(--login-accent);
        --bs-btn-disabled-border-color: var(--login-accent);
        background-color: var(--login-accent);
        border-color: var(--login-accent);
        color: #1c1917;
    }

    .login-auth-page .btn-primary:hover,
    .login-auth-page .btn-primary:focus,
    .login-auth-page .btn-primary:focus-visible,
    .login-auth-page .btn-primary:active {
        background-color: var(--login-accent);
        border-color: var(--login-accent);
        color: #1c1917;
        box-shadow: 0 0 0 0.2rem rgba(235, 184, 30, 0.28), 0 14px 28px -12px rgba(235, 184, 30, 0.8);
    }

    .login-auth-page .btn-primary:hover {
        transform: translateY(-1px);
    }

    .login-auth-page .btn-primary:disabled,
    .login-auth-page .btn-primary:disabled:hover {
        background-color: var(--login-accent);
        border-color: var(--login-accent);
        color: #1c1917;
        opacity: 0.72;
        transform: none;
        box-shadow: none;
    }

    .login-auth-page,
    .login-auth-page button,
    .login-auth-page input,
    .login-auth-page textarea,
    .login-auth-page select,
    .login-auth-page .form-control,
    .login-auth-page .btn,
    .login-auth-page .form-label,
    .login-auth-page .form-check-label {
        font-family: "Cairo", sans-serif;
    }

    .login-auth-page .form-control-solid {
        background-color: #fff;
        border: 1px solid #e7e2d6;
        border-radius: 0.8rem;
        min-height: 50px;
        padding: 0.72rem 0.95rem;
        color: #1c1917;
        font-size: 0.98rem;
        font-weight: 600;
        line-height: 1.45;
        box-shadow: inset 0 1px 1px rgba(28, 25, 23, 0.03);
        transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
    }

    .login-auth-page .form-control-solid::placeholder {
        color: #a8a29e;
        font-weight: 500;
        opacity: 1;
    }

    .login-auth-page .form-control-solid:hover {
        border-color: rgba(235, 184, 30, 0.7);
        background-color: #fffdf8;
    }

    .login-auth-page .form-control-solid:focus {
        background-color: #fff;
        border-color: var(--login-accent);
        box-shadow: 0 0 0 4px rgba(235, 184, 30, 0.16);
    }

    .login-auth-page .form-control-solid:-webkit-autofill,
    .login-auth-page .form-control-solid:-webkit-autofill:hover,
    .login-auth-page .form-control-solid:-webkit-autofill:focus {
        -webkit-text-fill-color: #1c1917;
        caret-color: #1c1917;
        font-family: "Cairo", sans-serif;
        box-shadow: inset 0 0 0 1000px #fffdf6, 0 0 0 4px rgba(235, 184, 30, 0.08);
        transition: background-color 9999s ease-out;
    }

    .login-auth-page .form-check-input {
        border-color: rgba(235, 184, 30, 0.65);
        accent-color: var(--login-accent);
    }

    .login-auth-page .form-check-input:hover {
        border-color: var(--login-accent);
    }

    .login-auth-page .form-check-input:focus {
        border-color: var(--login-accent);
        box-shadow: 0 0 0 0.2rem rgba(235, 184, 30, 0.25);
    }

    .login-auth-page .form-check-input:checked {
        background-color: var(--login-accent);
        border-color: var(--login-accent);
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20'%3e%3cpath fill='none' stroke='%231c1917' stroke-linecap='round' stroke-linejoin='round' stroke-width='3' d='m6 10 3 3 6-6'/%3e%3c/svg%3e");
    }

    .login-auth-page a.login-auth-field-link,
    .login-auth-page a.login-auth-field-link:hover,
    .login-auth-page a.login-auth-field-link:focus,
    .login-auth-page a.login-auth-field-link:active {
        display: inline-flex;
        align-items: center;
        gap: 0.28rem;
        flex: none;
        color: #a78414;
        font-family: "Cairo", sans-serif;
        font-size: 0.8rem;
        font-weight: 500;
        line-height: 1.2;
        letter-spacing: 0;
        white-space: nowrap;
        text-decoration: none;
    }

    .login-auth-page a.login-auth-field-link:hover,
    .login-auth-page a.login-auth-field-link:focus-visible {
        color: #ebb81e;
        text-decoration: underline;
        text-underline-offset: 3px;
    }

    .login-auth-field-link__icon {
        width: 0.92rem;
        height: 0.92rem;
        display: block;
        flex: none;
    }

    .login-auth-label-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 0.4rem;
    }

    .login-auth-label-row .form-label {
        margin-bottom: 0;
    }

    .login-auth-hint {
        margin: 0.5rem 0 0;
        font-size: 0.8rem;
        font-weight: 600;
        line-height: 1.7;
        color: #78716c;
    }

    .login-auth-register {
        margin-top: 1.15rem;
        text-align: center;
        font-size: 0.9rem;
        font-weight: 600;
        color: var(--login-muted);
    }

    .login-auth-register a,
    .login-auth-register a:hover,
    .login-auth-register a:focus,
    .login-auth-register a:active {
        color: var(--login-accent);
        text-decoration: none;
        font-weight: 700;
    }

    .login-auth-register a:hover,
    .login-auth-register a:focus {
        text-decoration: underline;
        text-underline-offset: 3px;
    }

    .login-auth-back {
        margin-top: 1.15rem;
        text-align: center;
    }

    .login-auth-notice--success {
        border-color: rgba(235, 184, 30, 0.45);
        background: linear-gradient(135deg, rgba(255, 251, 235, 0.98) 0%, rgba(255, 247, 214, 0.94) 100%);
    }

    .login-auth-page .text-primary {
        color: var(--login-accent) !important;
    }

    .indicator-progress { display: none; }
    [data-kt-indicator="on"] .indicator-label { display: none; }
    [data-kt-indicator="on"] .indicator-progress { display: inline-block; }

    .page-loader {
        position: fixed;
        inset: 0;
        z-index: 1000;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(15, 23, 42, 0.28);
    }

    .login-product {
        display: inline-flex;
        direction: ltr;
        align-items: center;
        gap: 0.12rem;
        margin-top: 0;
        padding: 0.2rem;
        border-radius: 999px;
        background: #fff;
        border: 1px solid #efe8d6;
        box-shadow: 0 1px 2px rgba(28, 25, 23, 0.04);
    }

    .login-product__item {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.32rem;
        min-height: 2rem;
        padding: 0.28rem 0.9rem;
        border-radius: 999px;
        color: #78716c;
        background: transparent;
        font-family: "Cairo", sans-serif;
        font-size: 0.82rem;
        font-weight: 700;
        line-height: 1;
        letter-spacing: 0;
        white-space: nowrap;
    }

    .login-auth-page a.login-product__item,
    .login-auth-page a.login-product__item:hover,
    .login-auth-page a.login-product__item:focus,
    .login-auth-page a.login-product__item:active {
        color: #78716c;
        background: transparent;
        text-decoration: none;
    }

    .login-auth-page a.login-product__item:hover,
    .login-auth-page a.login-product__item:focus-visible {
        color: #6a5014;
        background: rgba(235, 184, 30, 0.16);
    }

    .login-auth-page a.login-product__item:focus-visible {
        outline: 2px solid #ebb81e;
        outline-offset: 2px;
    }

    .login-product__item.is-current {
        background: #ebb81e;
        color: #1c1917;
        box-shadow: inset 0 0 0 1px rgba(180, 130, 10, 0.08);
    }

    .login-product__icon {
        width: 0.78rem;
        height: 0.78rem;
        display: block;
        flex: none;
    }

</style>
