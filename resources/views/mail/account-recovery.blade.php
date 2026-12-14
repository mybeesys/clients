@php
    $rtl = app()->getLocale() === 'ar';
    $align = $rtl ? 'right' : 'left';
    $many = count($accounts) > 1;
    $passwordMode = ($mode ?? 'codes') === 'password';
    $first = $accounts[0] ?? ['company_name' => '', 'login_code' => ''];
    $preheader = $passwordMode
        ? ($many
            ? __('main.company_portal.reset_preheader_many')
            : __('main.company_portal.reset_preheader_one', ['company' => $first['company_name'], 'code' => $first['login_code']]))
        : ($many
            ? __('main.company_portal.codes_preheader_many')
            : __('main.company_portal.codes_preheader_one', ['company' => $first['company_name'], 'code' => $first['login_code']]));
    $hello = filled($holderName)
        ? __('main.company_portal.codes_hello', ['name' => $holderName])
        : __('main.company_portal.codes_hello_plain');
    $intro = $passwordMode
        ? ($many ? __('main.company_portal.reset_intro_many') : __('main.company_portal.reset_intro_one'))
        : ($many ? __('main.company_portal.codes_intro_many') : __('main.company_portal.codes_intro_one'));
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $preheader }}</title>
</head>
<body style="margin:0;padding:0;background:#faf8f2;color:#1a1a1a;font-family:Cairo,Tahoma,Arial,sans-serif;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;">{{ $preheader }}</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#faf8f2;padding:28px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border:1px solid rgba(235,184,30,.35);border-top:4px solid #ebb81e;border-radius:24px;overflow:hidden;">
                    <tr>
                        <td style="padding:28px 28px 8px;text-align:{{ $align }};">
                            <div style="font-size:13px;font-weight:800;letter-spacing:.08em;color:#ebb81e;">MY BEE</div>
                            <h1 style="margin:10px 0 0;font-size:24px;line-height:1.35;font-weight:800;color:#1c1917;">
                                {{ $passwordMode ? __('main.company_portal.reset_mail_title') : __('main.company_portal.codes_mail_title') }}
                            </h1>
                            <p style="margin:12px 0 0;font-size:15px;line-height:1.8;color:#4b5563;">{{ $hello }}</p>
                            <p style="margin:8px 0 0;font-size:15px;line-height:1.8;color:#4b5563;">{{ $intro }}</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:8px 28px 8px;">
                            @foreach ($accounts as $account)
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 14px;background:#fffaf0;border:1px solid rgba(235,184,30,.45);border-radius:16px;">
                                    <tr>
                                        <td style="padding:16px 18px;text-align:{{ $align }};">
                                            <div style="font-size:12px;font-weight:700;color:#9a7410;">{{ __('main.company_portal.mail_company_name') }}</div>
                                            <div style="margin-top:4px;font-size:18px;font-weight:800;color:#1c1917;">{{ $account['company_name'] }}</div>

                                            <div style="margin-top:14px;font-size:12px;font-weight:700;color:#9a7410;">{{ __('main.company_portal.company_code') }}</div>
                                            <table role="presentation" dir="ltr" cellpadding="0" cellspacing="6" style="margin-top:8px;border-collapse:separate;">
                                                <tr>
                                                    @foreach (str_split((string) $account['login_code']) as $digit)
                                                        <td style="width:36px;height:42px;text-align:center;vertical-align:middle;background:#ffffff;border:1px solid rgba(235,184,30,.75);border-radius:10px;font-size:20px;font-weight:800;color:#1c1917;font-family:Tahoma,Arial,sans-serif;">{{ $digit }}</td>
                                                    @endforeach
                                                </tr>
                                            </table>
                                            <div dir="ltr" style="margin-top:8px;font-size:13px;font-weight:700;color:#57534e;font-family:Tahoma,Arial,sans-serif;">
                                                {{ __('main.company_portal.mail_copy_code') }} {{ $account['login_code'] }}
                                            </div>

                                            @if ($passwordMode && filled($account['reset_url'] ?? null))
                                                <div style="text-align:center;padding-top:16px;">
                                                    <a href="{{ $account['reset_url'] }}" style="display:inline-block;background:#ebb81e;color:#1c1917;text-decoration:none;font-weight:800;border-radius:14px;padding:12px 22px;font-size:15px;">{{ __('main.company_portal.reset_button') }}</a>
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                </table>
                            @endforeach
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:4px 28px 28px;text-align:{{ $align }};">
                            @unless ($passwordMode)
                                <div style="text-align:center;padding-bottom:16px;">
                                    <a href="{{ route('login') }}" style="display:inline-block;background:#ebb81e;color:#1c1917;text-decoration:none;font-weight:800;border-radius:14px;padding:12px 22px;font-size:15px;">{{ __('main.company_portal.codes_sign_in') }}</a>
                                </div>
                                <p style="margin:0;font-size:13px;line-height:1.7;color:#6b7280;">
                                    {{ __('main.company_portal.codes_password_note') }}
                                    <a href="{{ route('login.forgot-password') }}" style="color:#9a7410;font-weight:700;">{{ __('main.company_portal.forgot_password') }}</a>
                                </p>
                            @else
                                <p style="margin:0;font-size:13px;line-height:1.7;color:#6b7280;">{{ __('main.company_portal.reset_code_hint') }}</p>
                            @endunless
                            <p style="margin:10px 0 0;font-size:13px;line-height:1.7;color:#6b7280;">{{ __('main.company_portal.codes_ignore') }}</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
