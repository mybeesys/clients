<?php

namespace App\Services;

use App\Mail\CompanyLoginCodesMail;
use App\Mail\PasswordResetLinksMail;
use App\Models\Company;
use App\Models\User;
use App\Support\AccountRecoveryToken;
use App\Support\TenantContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class AccountRecoveryService
{
    public function __construct(
        private CompanyAccountLookup $accounts,
        private AccountRecoveryToken $tokens,
    ) {}

    public function sendCompanyCodes(string $email): RecoveryDispatch
    {
        $email = $this->normalizeEmail($email);
        $accounts = $this->accounts->findByEmail($email);

        if ($accounts->isEmpty()) {
            return RecoveryDispatch::unmatched();
        }

        try {
            Mail::to($email)->send(new CompanyLoginCodesMail(
                $this->holderName($accounts),
                $accounts->all(),
            ));
        } catch (Throwable $exception) {
            Log::error('Company code mail failed', [
                'email' => $email,
                'exception' => $exception->getMessage(),
            ]);

            return RecoveryDispatch::failed();
        }

        return RecoveryDispatch::sent();
    }

    public function sendPasswordResets(string $email): RecoveryDispatch
    {
        $email = $this->normalizeEmail($email);
        $accounts = $this->accounts->findByEmail($email);

        if ($accounts->isEmpty()) {
            return RecoveryDispatch::unmatched();
        }

        $withLinks = $accounts->map(function (array $account) use ($email): array {
            $token = $this->tokens->issue($email, (int) $account['company_id']);
            $account['reset_url'] = route('login.reset-password', ['token' => $token]);

            return $account;
        })->all();

        try {
            Mail::to($email)->send(new PasswordResetLinksMail(
                $this->holderName($accounts),
                $withLinks,
            ));
        } catch (Throwable $exception) {
            Log::error('Password reset mail failed', [
                'email' => $email,
                'exception' => $exception->getMessage(),
            ]);

            return RecoveryDispatch::failed();
        }

        return RecoveryDispatch::sent();
    }

    /**
     * @return array{email: string, company_name: string, login_code: string}|null
     */
    public function previewPasswordReset(string $token): ?array
    {
        $payload = $this->tokens->get($token);

        if ($payload === null) {
            return null;
        }

        $company = Company::query()->find($payload['company_id']);

        if ($company === null) {
            return null;
        }

        $name = trim((string) $company->name);

        return [
            'email' => $payload['email'],
            'company_name' => $name !== '' ? $name : __('main.company_portal.unnamed_company'),
            'login_code' => (string) $company->login_code,
        ];
    }

    public function resetPassword(string $token, string $password): PasswordResetResult
    {
        $payload = $this->tokens->get($token);

        if ($payload === null) {
            return PasswordResetResult::invalid();
        }

        $company = Company::query()->with('tenant')->find($payload['company_id']);

        if ($company === null) {
            $this->tokens->forget($token);

            return PasswordResetResult::invalid();
        }

        $email = $payload['email'];

        try {
            $central = User::query()
                ->whereRaw('LOWER(TRIM(email)) = ?', [$email])
                ->first();

            $linked = $central instanceof User
                && $central->accessibleCompanies()->where('companies.id', $company->id)->exists();

            if ($linked) {
                $central->password = $password;
                $central->save();
                $this->updateTenantPassword($company, $email, (string) $central->getAuthPassword());
            } else {
                $updated = $this->updateTenantPassword($company, $email, Hash::make($password));

                if (! $updated) {
                    return PasswordResetResult::failed();
                }
            }
        } catch (Throwable $exception) {
            Log::error('Password reset failed', [
                'email' => $email,
                'company_id' => $company->id,
                'exception' => $exception->getMessage(),
            ]);

            return PasswordResetResult::failed();
        }

        $this->tokens->forget($token);

        $name = trim((string) $company->name);

        return PasswordResetResult::ok(
            $email,
            $name !== '' ? $name : __('main.company_portal.unnamed_company'),
            (string) $company->login_code,
        );
    }

    private function updateTenantPassword(Company $company, string $email, string $hash): bool
    {
        $tenant = $company->tenant;

        if ($tenant === null || $hash === '') {
            return false;
        }

        try {
            $updated = TenantContext::run($tenant, function () use ($email, $hash): int {
                if (! Schema::hasTable('emp_employees') || ! Schema::hasColumn('emp_employees', 'email')) {
                    return 0;
                }

                $query = DB::table('emp_employees')
                    ->whereRaw('LOWER(TRIM(email)) = ?', [strtolower($email)]);

                if (Schema::hasColumn('emp_employees', 'deleted_at')) {
                    $query->whereNull('deleted_at');
                }

                return $query->update(['password' => $hash]);
            });
        } catch (Throwable $exception) {
            Log::warning('Tenant password update failed', [
                'company_id' => $company->id,
                'exception' => $exception->getMessage(),
            ]);

            return false;
        }

        return $updated > 0;
    }

    /**
     * @param  Collection<int, array{holder_name?: string}>  $accounts
     */
    private function holderName(Collection $accounts): string
    {
        return (string) $accounts
            ->pluck('holder_name')
            ->map(fn ($name): string => trim((string) $name))
            ->filter()
            ->sortByDesc(fn (string $name): int => mb_strlen($name))
            ->first() ?? '';
    }

    private function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }
}
