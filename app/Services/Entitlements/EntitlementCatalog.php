<?php

namespace App\Services\Entitlements;

use App\Models\EntitlementProduct;
use App\Models\EntitlementSetting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class EntitlementCatalog
{
    public function currency(): string
    {
        return (string) $this->setting('currency', config('entitlements.currency', 'SAR'));
    }

    public function yearlyMonthsCharged(): int
    {
        $months = (int) $this->setting('yearly_months_charged', config('entitlements.yearly_months_charged', 10));

        return max(1, min(12, $months));
    }

    public function yearlyMonthsGifted(): int
    {
        return max(0, 12 - $this->yearlyMonthsCharged());
    }

    public function vatRate(): float
    {
        $rate = (float) $this->setting('vat_rate', config('entitlements.vat_rate', 0.15));

        return max(0, min(1, $rate));
    }

    public function platform(): array
    {
        $fromDb = $this->products()
            ->firstWhere('type', EntitlementProduct::TYPE_PLATFORM);

        if ($fromDb) {
            return $fromDb;
        }

        return (array) config('entitlements.platform', []);
    }

    /**
     * @return array<string, array>
     */
    public function quotas(): array
    {
        $fromConfig = (array) config('entitlements.quotas', []);
        foreach ($fromConfig as $key => &$quota) {
            if (is_array($quota) && ! isset($quota['key'])) {
                $quota['key'] = $key;
            }
        }
        unset($quota);

        $fromDb = $this->products()
            ->where('type', EntitlementProduct::TYPE_QUOTA)
            ->keyBy('key')
            ->all();

        if ($fromDb === []) {
            return $fromConfig;
        }

        return array_replace($fromConfig, $fromDb);
    }

    public function quota(string $key): ?array
    {
        return $this->quotas()[$key] ?? null;
    }

    public function groups(): array
    {
        $groups = (array) config('entitlements.groups', []);
        if ($groups !== []) {
            return $groups;
        }

        // Derive groups from modules when config cache is stale/empty.
        $derived = [];
        foreach ($this->modules() as $module) {
            $groupKey = $module['group'] ?? null;
            if (! is_string($groupKey) || $groupKey === '' || isset($derived[$groupKey])) {
                continue;
            }
            $derived[$groupKey] = [
                'name_en' => $groupKey,
                'name_ar' => $groupKey,
            ];
        }

        return $derived;
    }

    public function modules(): Collection
    {
        $fromConfig = collect(config('entitlements.modules', []))
            ->map(function ($module, $key) {
                if (! is_array($module)) {
                    return null;
                }
                $module['key'] = $module['key'] ?? $key;

                return $module;
            })
            ->filter()
            ->keyBy('key');

        $fromDb = $this->products()
            ->where('type', EntitlementProduct::TYPE_MODULE)
            ->keyBy('key');

        // Prefer DB rows when present, but keep any config modules missing from DB
        // (e.g. after a partial seed that only wrote the platform row).
        if ($fromDb->isEmpty()) {
            return $fromConfig;
        }

        return $fromConfig->merge($fromDb);
    }

    public function module(string $key): array
    {
        $module = $this->modules()->get($key);

        if (! is_array($module)) {
            throw new InvalidArgumentException("Unknown entitlement module [{$key}].");
        }

        return $module;
    }

    public function hasModule(string $key): bool
    {
        return $this->modules()->has($key);
    }

    /**
     * @param  list<string>  $selected
     * @return list<string>
     */
    public function resolveDependencies(array $selected): array
    {
        $resolved = [];
        $queue = array_values(array_unique(array_filter($selected)));

        while ($queue !== []) {
            $key = array_shift($queue);

            if (! $this->hasModule($key) || in_array($key, $resolved, true)) {
                continue;
            }

            $resolved[] = $key;

            foreach ($this->module($key)['requires'] ?? [] as $required) {
                if (! in_array($required, $resolved, true)) {
                    $queue[] = $required;
                }
            }
        }

        sort($resolved);

        return $resolved;
    }

    /**
     * Soft dependency: module needs at least one of requires_any in the selection.
     *
     * @param  list<string>  $modules
     * @return list<string> module keys that fail the check
     */
    public function missingRequiresAny(array $modules): array
    {
        $failing = [];

        foreach ($modules as $key) {
            if (! $this->hasModule($key)) {
                continue;
            }

            $any = $this->moduleRequiresAny($key);

            if ($any === []) {
                continue;
            }

            foreach ($any as $candidate) {
                if (in_array($candidate, $modules, true)) {
                    continue 2;
                }
            }

            $failing[] = $key;
        }

        return $failing;
    }

    /**
     * @return list<string>
     */
    public function moduleRequiresAny(string $key): array
    {
        if (! $this->hasModule($key)) {
            return [];
        }

        $fromModule = $this->module($key)['requires_any'] ?? null;

        if (is_array($fromModule) && $fromModule !== []) {
            return array_values($fromModule);
        }

        $fromConfig = config("entitlements.modules.{$key}.requires_any", []);

        return is_array($fromConfig) ? array_values($fromConfig) : [];
    }

    public function toFrontend(): array
    {
        $localeIsAr = app()->getLocale() === 'ar';
        $platform = $this->platform();

        return [
            'currency' => $this->currency(),
            'vat_rate' => $this->vatRate(),
            'yearly_months_charged' => $this->yearlyMonthsCharged(),
            'yearly_months_gifted' => $this->yearlyMonthsGifted(),
            'platform' => [
                'key' => $platform['key'] ?? 'platform',
                'name' => $localeIsAr
                    ? ($platform['name_ar'] ?? $platform['name_en'])
                    : ($platform['name_en'] ?? $platform['name_ar']),
                'description' => $localeIsAr
                    ? ($platform['description_ar'] ?? $platform['description_en'] ?? null)
                    : ($platform['description_en'] ?? $platform['description_ar'] ?? null),
                'price_month' => 0,
                'billable' => false,
                'always_included' => true,
                'includes' => $this->moduleIncludes($platform, $localeIsAr),
            ],
            'recommendations' => $this->recommendationsForFrontend($localeIsAr),
            'quotas' => collect($this->quotas())->map(function (array $quota, $key) use ($localeIsAr) {
                return [
                    'key' => $quota['key'] ?? $key,
                    'name' => $localeIsAr ? ($quota['name_ar'] ?? $quota['name_en']) : ($quota['name_en'] ?? $quota['name_ar']),
                    'min' => (int) ($quota['min'] ?? 1),
                    'max' => (int) ($quota['max'] ?? 100),
                    'included' => (int) ($quota['included'] ?? 0),
                    'price_per_extra_month' => (float) ($quota['price_per_extra_month'] ?? 0),
                    'linked_module' => $quota['linked_module'] ?? null,
                ];
            })->values()->all(),
            'groups' => collect($this->groups())->map(function (array $group, string $key) use ($localeIsAr) {
                return [
                    'key' => $key,
                    'name' => $localeIsAr ? ($group['name_ar'] ?? $group['name_en']) : ($group['name_en'] ?? $group['name_ar']),
                ];
            })->values()->all(),
            'modules' => $this->modules()->map(function (array $module, $mapKey) use ($localeIsAr) {
                $key = $module['key'] ?? $mapKey;
                $builderHidden = (bool) ($module['builder_hidden']
                    ?? $module['meta']['builder_hidden']
                    ?? config("entitlements.modules.{$key}.builder_hidden", false));
                // Hidden/bundled modules (e.g. reports) stay in entitlements but never bill on the plan invoice.
                $priceMonth = $builderHidden
                    ? 0.0
                    : (float) ($module['price_month'] ?? config("entitlements.modules.{$key}.price_month", 0));

                return [
                    'key' => $key,
                    'group' => $module['group'] ?? 'operations',
                    'name' => $localeIsAr ? ($module['name_ar'] ?? $module['name_en']) : ($module['name_en'] ?? $module['name_ar']),
                    'description' => $localeIsAr
                        ? ($module['description_ar'] ?? $module['description_en'] ?? null)
                        : ($module['description_en'] ?? $module['description_ar'] ?? null),
                    'price_month' => $priceMonth,
                    'requires' => array_values($module['requires'] ?? []),
                    'requires_any' => $this->moduleRequiresAny((string) $key),
                    'grants' => array_values($module['grants'] ?? $module['meta']['grants'] ?? []),
                    'includes' => $this->moduleIncludes($module, $localeIsAr),
                    'included_employees' => $this->seatsFromModuleArray($module),
                    'icon' => $module['icon'] ?? null,
                    'locked' => false,
                    'always_included' => false,
                    'depends_on_platform' => false,
                    'builder_hidden' => $builderHidden,
                    'inline_quota' => $this->resolveInlineQuotaKey((string) $key, $module),
                ];
            })->values()->all(),
        ];
    }

    /**
     * Prefer module/meta, then live config — so stale DB rows still get in-card counters.
     */
    protected function resolveInlineQuotaKey(string $key, array $module): ?string
    {
        $fromModule = $module['inline_quota'] ?? $module['meta']['inline_quota'] ?? null;
        if (is_string($fromModule) && $fromModule !== '') {
            return $fromModule;
        }

        $fromConfig = config("entitlements.modules.{$key}.inline_quota");

        return is_string($fromConfig) && $fromConfig !== '' ? $fromConfig : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function recommendationsForFrontend(bool $localeIsAr): array
    {
        $raw = $this->setting('recommendations', config('entitlements.recommendations', []));
        if (! is_array($raw) || $raw === []) {
            $raw = config('entitlements.recommendations', []);
        }

        return collect($raw)
            ->filter(fn ($rec) => is_array($rec) && ($rec['active'] ?? true))
            ->sortBy(fn ($rec) => (int) ($rec['sort_order'] ?? 100))
            ->map(function (array $rec) use ($localeIsAr) {
                return [
                    'key' => $rec['key'],
                    'name' => $localeIsAr ? ($rec['name_ar'] ?? $rec['name_en']) : ($rec['name_en'] ?? $rec['name_ar']),
                    'description' => $localeIsAr
                        ? ($rec['description_ar'] ?? $rec['description_en'] ?? null)
                        : ($rec['description_en'] ?? $rec['description_ar'] ?? null),
                    'modules' => array_values($rec['modules'] ?? []),
                    'quotas' => $rec['quotas'] ?? [],
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $module
     * @return list<string>
     */
    protected function moduleIncludes(array $module, bool $localeIsAr): array
    {
        $includes = $module['includes'] ?? $module['meta']['includes'] ?? [];
        if (! is_array($includes) || $includes === []) {
            return [];
        }

        if (isset($includes['ar']) || isset($includes['en'])) {
            $list = $localeIsAr
                ? ($includes['ar'] ?? $includes['en'] ?? [])
                : ($includes['en'] ?? $includes['ar'] ?? []);

            return array_values(array_filter(array_map('strval', is_array($list) ? $list : [])));
        }

        return array_values(array_filter(array_map('strval', $includes)));
    }

    /**
     * @param  array<string, mixed>  $module
     */
    protected function seatsFromModuleArray(array $module): int
    {
        if (array_key_exists('included_employees', $module) && $module['included_employees'] !== null) {
            return max(0, (int) $module['included_employees']);
        }

        if (array_key_exists('included', $module) && $module['included'] !== null) {
            return max(0, (int) $module['included']);
        }

        return 1;
    }

    /**
     * @return Collection<int, array>
     */
    protected function products(): Collection
    {
        if (! $this->tableReady('entitlement_products')) {
            return collect();
        }

        return Cache::remember('entitlement_catalog_products', now()->addMinutes(30), function () {
            return EntitlementProduct::query()
                ->active()
                ->orderBy('sort_order')
                ->get()
                ->map(fn (EntitlementProduct $product) => $product->toCatalogArray());
        });
    }

    /**
     * Platform employee allowance plus seats bundled with the selected modules.
     *
     * @param  list<string>  $moduleKeys
     */
    public function includedEmployees(array $moduleKeys): int
    {
        $quota = $this->quota('employees') ?? [];
        $base = (int) ($quota['included'] ?? 0);
        $min = (int) ($quota['min'] ?? 0);
        $fromModules = 0;

        foreach ($this->resolveDependencies($moduleKeys) as $key) {
            if (! $this->hasModule($key)) {
                continue;
            }

            $fromModules += $this->moduleIncludedEmployees($key);
        }

        return max($min, $base + $fromModules);
    }

    public function moduleIncludedEmployees(string $key): int
    {
        if (! $this->hasModule($key)) {
            return 0;
        }

        return $this->seatsFromModuleArray($this->module($key));
    }

    public function forgetCaches(): void
    {
        Cache::forget('entitlement_catalog_products');
        Cache::forget('entitlement_catalog_settings');
    }

    protected function setting(string $key, mixed $default = null): mixed
    {
        if (! $this->tableReady('entitlement_settings')) {
            return $default;
        }

        return EntitlementSetting::getValue($key, $default);
    }

    protected function tableReady(string $table): bool
    {
        try {
            return Schema::hasTable($table);
        } catch (\Throwable) {
            return false;
        }
    }
}
