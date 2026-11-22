<?php

namespace App\Jobs;

use App\Models\Tenant;
use App\Models\User;
use App\Services\GrantTenantAdminPermissionsService;
use App\Support\TenantAppAutoloader;
use DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;


class SeedTenantDatabase implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(protected Tenant $tenant)
    {
        $this->tenant = $tenant;
    }


    public function handle(): void
    {
        TenantAppAutoloader::register();

        $ownerUser = User::query()->find($this->tenant->user_id);

        try {
            $this->tenant->run(function () use ($ownerUser) {
                $this->insertDefaultEstablishment();
                $this->insertDefaultPosDevice();
                $this->insertPermissions();
                $this->insertOwnerEmployee($ownerUser);
                $this->insertCountries();
            });
        } catch (\Exception $e) {
            \Log::error('Seeding failed: ' . $e->getMessage());
            \Log::error('Trace: ' . $e->getTraceAsString());

            throw $e;
        }
    }

    private function insertOwnerEmployee(?User $ownerUser): void
    {
        if ($ownerUser === null || ! filled($ownerUser->email)) {
            return;
        }

        try {
            $default_est_id = DB::table('est_establishments')->whereNotNull('parent_id')->first()?->id;
            $emailLocalPart = Str::before($ownerUser->email, '@');

            DB::table('emp_employees')->updateOrInsert([
                'email' => $ownerUser->email,
            ], [
                'name' => Str::limit($ownerUser->name, 50, ''),
                'name_en' => Str::limit($emailLocalPart, 50, ''),
                'user_name' => Str::limit($emailLocalPart, 50, ''),
                'establishment_id' => $default_est_id,
                'password' => $ownerUser->getAuthPassword(),
                'phone_number' => $this->tenant->owner_phone_number ?? null,
                'pin' => $ownerUser->pin,
                'ems_access' => true,
                'pos_is_active' => true,
            ]);

            $employee_id = DB::table('emp_employees')->where('email', $ownerUser->email)->value('id');

            if ($employee_id) {
                app(GrantTenantAdminPermissionsService::class)->grantAdminEmployee($ownerUser->email);
            }
        } catch (\Exception $e) {
            \Log::error('Owner employee insertion failed: ' . $e->getMessage());
            throw $e;
        }
    }

    private function insertPermissions()
    {
        try {
            $loaded = \App\Support\TenantPermissionCatalog::load();
            $permissions = $loaded['permissions'];

            if ($permissions === []) {
                \Log::warning('No tenant permission files loaded.', [
                    'tried' => $loaded['tried'],
                ]);

                return;
            }

            foreach ($permissions as $permission) {
                DB::table('permissions')->updateOrInsert([
                    'name' => $permission['name']
                ], [
                    'type' => $permission['type'],
                    'name_ar' => $permission['name_ar'],
                    'description' => $permission['description'],
                    'description_ar' => $permission['description_ar'],
                    'guard_name' => 'web'
                ]);
            }
        } catch (\Exception $e) {
            \Log::error('Permissions insertion failed: ' . $e->getMessage());
            throw $e; // Or handle as needed
        }
    }

    private function insertDefaultEstablishment()
    {
        if (! Schema::hasTable('est_establishments')) {
            throw new RuntimeException(
                'Table est_establishments is missing. Tenant migrations did not run. '.
                'Run: php artisan tenants:migrate --tenants='.$this->tenant->getTenantKey()
            );
        }

        DB::table('est_establishments')->updateOrInsert(
            ['name_en' => 'main', 'parent_id' => null],
            [
                'name' => 'الفرع الرئيسي',
                'is_main' => true,
            ]
        );
        $id = DB::table('est_establishments')
            ->where('name_en', 'main')->whereNull('parent_id')
            ->value('id');
        if ($id) {
            DB::table('est_establishments')->updateOrInsert([
                'parent_id' => $id,
                'name_en' => 'main',
            ], [
                'name' => 'الفرع الرئيسي',
                'is_main' => false,
            ]);
        }
    }

    /**
     * First-time default cashier terminal on the operational branch (child of main).
     * Leaves token null so the POS app can pair normally.
     */
    private function insertDefaultPosDevice(): void
    {
        if (! Schema::hasTable('est_pos')) {
            \Log::warning('Skipped default POS seed: est_pos table is missing.', [
                'tenant' => $this->tenant->getTenantKey(),
            ]);

            return;
        }

        $establishmentId = DB::table('est_establishments')
            ->whereNotNull('parent_id')
            ->orderBy('id')
            ->value('id');

        if (! $establishmentId) {
            \Log::warning('Skipped default POS seed: default branch not found.', [
                'tenant' => $this->tenant->getTenantKey(),
            ]);

            return;
        }

        $now = now();
        $payload = [
            'type' => 'cashier',
            'ref' => 'POS1',
            'updated_at' => $now,
        ];

        $activeQuery = DB::table('est_pos')
            ->where('name', 'pos1')
            ->where('establishment_id', $establishmentId);

        if (Schema::hasColumn('est_pos', 'deleted_at')) {
            $activeQuery->whereNull('deleted_at');
        }

        $existingId = $activeQuery->value('id');

        if ($existingId) {
            DB::table('est_pos')->where('id', $existingId)->update($payload);

            return;
        }

        if (Schema::hasColumn('est_pos', 'deleted_at')) {
            $trashedId = DB::table('est_pos')
                ->where('name', 'pos1')
                ->where('establishment_id', $establishmentId)
                ->whereNotNull('deleted_at')
                ->value('id');

            if ($trashedId) {
                DB::table('est_pos')->where('id', $trashedId)->update($payload + [
                    'deleted_at' => null,
                ]);

                return;
            }
        }

        DB::table('est_pos')->insert($payload + [
            'name' => 'pos1',
            'establishment_id' => $establishmentId,
            'created_at' => $now,
        ]);
    }

    private function insertNotificationsSettings()
    {
        DB::table('notification_settings')->updateOrInsert(
            [
                'type' => 'created_emp',
                'sendType' => 'email',
            ],
            [
                'template' => json_encode([
                    'created_emp_internal_notification_subject_ar' => 'موظف جديد',
                    'created_emp_internal_notification_subject_en' => 'New employee',
                    'bcc' => null,
                    'cc' => null,
                    'created_emp_internal_notification_body_ar' => '<h2>حساب جديد</h2><p>تم إنشاء حساب جديد من قبل {created_by} في الساعة {created_time} بتاريخ {created_date}&nbsp;</p><p><strong>معلومات الحساب:</strong></p><ol><li>الاسم: {employee_name}</li><li>اسم المستخدم: {employee_username}</li><li>كلمة المرور: {employee_password}</li><li>رمز الدخول لنقطة البيع: {employee_pin}</li><li>الراتب الإجمالي: {employee_total_wage}<br>&nbsp;</li></ol>',
                    'created_emp_internal_notification_body_en' => '<p>A new account was created by {created_by} at {created_time} on {created_date}.</p><p><strong>Account Information:</strong></p><ol><li>Name: {employee_name}</li><li>Username: {employee_username}</li><li>Password: {employee_password}</li><li>POS Access Code: {employee_pin}</li><li>Total Wage: {employee_total_wage}</li></ol>',
                ]),
                'is_active' => true,
            ]
        );
    }

    private function insertCountries()
    {
        try {
            if (Schema::hasTable('countries') && DB::table('countries')->exists()) {
                return;
            }

            $filePath = base_path('/data/countries.json');
            $countriesData = json_decode(file_get_contents($filePath), true);

            if (! is_array($countriesData)) {
                return;
            }

            $timestamp = now();
            $rows = [];

            foreach ($countriesData as $country) {
                $currencyData = $country['currencies'] ?? [];
                $currencyNameEn = $currencySymbolEn = $currencyNameAr = $currencySymbolAr = null;

                if (! empty($currencyData)) {
                    $firstCurrency = array_values($currencyData)[0];
                    $currencyNameEn = $firstCurrency['name'] ?? null;
                    $currencySymbolEn = $firstCurrency['symbol'] ?? null;
                    $currencyNameAr = $firstCurrency['translations']['ara']['name'] ?? null;
                    $currencySymbolAr = $firstCurrency['translations']['ara']['symbol'] ?? null;
                }

                $rows[] = [
                    'iso_code' => $country['cca2'] ?? null,
                    'name_en' => $country['name']['common'] ?? null,
                    'name_ar' => $country['translations']['ara']['common'] ?? null,
                    'dial_code' => isset($country['idd']['root'], $country['idd']['suffixes'])
                        ? $country['idd']['root'].$country['idd']['suffixes'][0]
                        : '+000',
                    'currency_name_en' => $currencyNameEn,
                    'currency_symbol_en' => $currencySymbolEn,
                    'currency_name_ar' => $currencyNameAr,
                    'currency_symbol_ar' => $currencySymbolAr,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
            }

            foreach (array_chunk($rows, 100) as $chunk) {
                DB::table('countries')->insert($chunk);
            }
        } catch (\Exception $e) {
            \Log::error('Countries insertion failed: ' . $e->getMessage());
            throw $e; // Or handle as needed
        }
    }
}
