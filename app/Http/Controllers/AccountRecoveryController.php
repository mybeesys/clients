<?php

namespace App\Http\Controllers;

use App\Services\AccountRecoveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountRecoveryController extends Controller
{
    public function __construct(private AccountRecoveryService $recovery) {}

    public function showCompanyCode(): View
    {
        return view('auth.company-code');
    }

    public function sendCompanyCode(Request $request): RedirectResponse
    {
        $email = $this->validatedEmail($request);
        $this->guardAttempts($request, 'company-code', $email);

        $result = $this->recovery->sendCompanyCodes($email);

        if ($result->matched && ! $result->delivered) {
            return back()
                ->withInput()
                ->with('error', __('main.company_portal.send_failed'));
        }

        return redirect()
            ->route('login.company-code')
            ->with('success', __('main.company_portal.sent_generic'));
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendForgotPassword(Request $request): RedirectResponse
    {
        $email = $this->validatedEmail($request);
        $this->guardAttempts($request, 'password-reset', $email);

        $result = $this->recovery->sendPasswordResets($email);

        if ($result->matched && ! $result->delivered) {
            return back()
                ->withInput()
                ->with('error', __('main.company_portal.send_failed'));
        }

        return redirect()
            ->route('login.forgot-password')
            ->with('success', __('main.company_portal.sent_generic'));
    }

    public function showResetPassword(string $token): View
    {
        $preview = $this->recovery->previewPasswordReset($token);

        return view('auth.reset-password', [
            'token' => $token,
            'valid' => $preview !== null,
            'companyName' => $preview['company_name'] ?? '',
        ]);
    }

    public function resetPassword(Request $request, string $token): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ], [], [
            'password' => __('main.company_portal.new_password'),
        ]);

        $result = $this->recovery->resetPassword($token, (string) $data['password']);

        if ($result->invalid) {
            return redirect()->route('login.reset-password', ['token' => $token]);
        }

        if (! $result->ok) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->with('error', __('main.company_portal.reset_failed'));
        }

        Auth::guard('web')->logout();
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->withInput([
                'email' => (string) $result->email,
                'company_code' => (string) $result->loginCode,
            ])
            ->with('success', __('main.company_portal.reset_success'));
    }

    private function validatedEmail(Request $request): string
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email', ''))),
        ]);

        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ], [], [
            'email' => __('main.company_portal.email'),
        ]);

        return (string) $data['email'];
    }

    private function guardAttempts(Request $request, string $bucket, string $email): void
    {
        $emailKey = $bucket.':email:'.sha1($email.'|'.$request->ip());
        $ipKey = $bucket.':ip:'.$request->ip();

        if (RateLimiter::tooManyAttempts($emailKey, 5) || RateLimiter::tooManyAttempts($ipKey, 20)) {
            $seconds = max(
                RateLimiter::availableIn($emailKey),
                RateLimiter::availableIn($ipKey),
            );

            throw ValidationException::withMessages([
                'email' => __('main.company_portal.throttled', ['seconds' => $seconds]),
            ]);
        }

        RateLimiter::hit($emailKey, 600);
        RateLimiter::hit($ipKey, 600);
    }
}
