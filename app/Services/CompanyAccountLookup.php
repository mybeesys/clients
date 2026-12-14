<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Tenant;
use App\Models\User;
use App\Support\CompanyLoginCode;
use App\Support\TenantContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Finds every company a person can sign in to.
 * Owners and linked users live on the central account.
 * Employees live in each company database, so those databases are checked too.
 */
class CompanyAccountLookup
{
    /**
     * @return Collection<int, array{
     *     company_id: int,
     *     company_name: string,
     *     login_code: string,
     *     holder_name: string
     * }>
     */
    public function findByEmail(string $email): Collection
    {
        $email = strtolower(trim($email));

        if ($email === '' || ! str_contains($email, '@')) {
            return collect();
        }

        $found = [];

        $user = User::query()
            ->whereRaw('LOWER(TRIM(email)) = ?', [$email])
            ->first();

        if ($user) {
            foreach ($user->accessibleCompanies()->with('tenant')->get() as $company) {
                $row = $this->present($company, (string) $user->name);

                if ($row !== null) {
                    $found[$row['company_id']] = $row;
                }
            }
        }

        $companies = Company::query()
            ->with('tenant')
            ->whereHas('tenant')
            ->get();

        foreach ($companies as $company) {
            if (isset($found[$company->id])) {
                continue;
            }

            $holder = $this->employeeName($company, $email);

            if ($holder === null) {
                continue;
            }

            $row = $this->present($company, $holder);

            if ($row !== null) {
                $found[$row['company_id']] = $row;
            }
        }

        return collect($found)
            ->sortBy(fn (array $row): string => mb_strtolower($row['company_name']))
            ->values();
    }

    /**
     * @return array{company_id: int, company_name: string, login_code: string, holder_name: string}|null
     */
    private function present(Company $company, string $holderName): ?array
    {
        try {
            $code = CompanyLoginCode::ensure($company);
        } catch (Throwable $exception) {
            Log::warning('Company login code could not be prepared', [
                'company_id' => $company->id,
                'exception' => $exception->getMessage(),
            ]);

            return null;
        }

        $name = trim((string) $company->name);

        return [
            'company_id' => (int) $company->id,
            'company_name' => $name !== '' ? $name : __('main.company_portal.unnamed_company'),
            'login_code' => $code,
            'holder_name' => trim($holderName),
        ];
    }

    private function employeeName(Company $company, string $email): ?string
    {
        $tenant = $company->tenant;

        if (! $tenant instanceof Tenant || ! $this->tenantDatabaseReady($tenant)) {
            return null;
        }

        try {
            return TenantContext::run($tenant, function () use ($email): ?string {
                if (! Schema::hasTable('emp_employees') || ! Schema::hasColumn('emp_employees', 'email')) {
                    return null;
                }

                $query = DB::table('emp_employees')
                    ->whereRaw('LOWER(TRIM(email)) = ?', [$email]);

                if (Schema::hasColumn('emp_employees', 'ems_access')) {
                    $query->where('ems_access', true);
                }

                if (Schema::hasColumn('emp_employees', 'deleted_at')) {
                    $query->whereNull('deleted_at');
                }

                $columns = ['email'];

                foreach (['name', 'user_name'] as $column) {
                    if (Schema::hasColumn('emp_employees', $column)) {
                        $columns[] = $column;
                    }
                }

                $employee = $query->first($columns);

                if ($employee === null) {
                    return null;
                }

                $name = trim((string) ($employee->name ?? ''));

                if ($name === '') {
                    $name = trim((string) ($employee->user_name ?? ''));
                }

                return $name;
            });
        } catch (Throwable $exception) {
            Log::warning('Company account lookup skipped a company database', [
                'company_id' => $company->id,
                'tenant_id' => $tenant->getTenantKey(),
                'exception' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    private function tenantDatabaseReady(Tenant $tenant): bool
    {
        try {
            return $tenant->database()->manager()->databaseExists(
                $tenant->database()->getName()
            );
        } catch (Throwable) {
            return false;
        }
    }
}
