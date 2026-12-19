<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ModuleRegistry;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Support\ModuleSetupMap;
use Illuminate\Support\Facades\DB;

final class PlatformTenantModuleActivationService
{
    /** @return list<array<string, mixed>> */
    public function catalog(Tenant $tenant): array
    {
        $active = TenantModule::query()
            ->where('tenant_id', $tenant->getKey())
            ->get(['module_name', 'is_active', 'installed_at'])
            ->keyBy('module_name');

        $registry = ModuleRegistry::query()->orderBy('sort')->get();
        $labels = $registry->keyBy('key')->mapWithKeys(fn (ModuleRegistry $module): array => [(string) $module->key => (string) $module->label]);

        return $registry
            ->map(function (ModuleRegistry $module) use ($active, $labels): array {
                $row = $active->get($module->key);
                $isCore = (bool) $module->is_core;
                $isReleased = $module->status === ModuleService::CATALOG_RELEASED;
                $dependencyKeys = ModuleSetupMap::deps((string) $module->key);
                $requiredSteps = ModuleSetupMap::MAP[(string) $module->key]['wajib'] ?? [];

                return [
                    'key' => (string) $module->key,
                    'label' => (string) $module->label,
                    'status' => (string) $module->status,
                    'is_core' => $isCore,
                    'active' => $isCore || ($isReleased && (bool) ($row?->is_active)),
                    'installed_at' => $row?->installed_at?->toIso8601String(),
                    'editable' => !$isCore && $isReleased,
                    'prerequisites' => array_values(array_map(
                        fn (string $key): string => $labels->get($key, $key),
                        $dependencyKeys,
                    )),
                    'required_steps' => array_values($requiredSteps),
                    'impact' => $isCore
                        ? 'Modul inti selalu aktif untuk ruang kerja ini.'
                        : ($isReleased
                            ? 'Aktivasi menambah menu dan kemampuan kerja modul ini; data setup yang tersisa perlu dilengkapi setelahnya.'
                            : 'Status katalog: '.app(PlatformModuleCatalogService::class)->statusLabel((string) $module->status).'. Modul tidak dapat diaktifkan dari panel tenant.'),
                ];
            })
            ->values()
            ->all();
    }

    /** @param array<string, mixed> $requested */
    /** @return array{changed:int,enabled:int,disabled:int,blocked:list<array{key:string,label:string,missing:list<string>}>,blocked_deactivations:list<array{key:string,label:string,dependents:list<string>}>} */
    public function sync(Tenant $tenant, array $requested, User $actor): array
    {
        $released = ModuleRegistry::query()
            ->where('is_core', false)
            ->where('status', ModuleService::CATALOG_RELEASED)
            ->orderBy('sort')
            ->get();
        $releasedKeys = $released->pluck('key')->all();
        $now = now();
        $changed = 0;
        $enabled = 0;
        $disabled = 0;
        $blocked = [];
        $blockedDeactivations = [];
        $before = [];
        $releasedLabels = $released->mapWithKeys(fn (ModuleRegistry $module): array => [(string) $module->key => (string) $module->label]);
        DB::connection($this->centralConnection())->transaction(function () use ($released, $releasedKeys, $releasedLabels, $requested, $tenant, $actor, $now, &$changed, &$enabled, &$disabled, &$blocked, &$blockedDeactivations, &$before): void {
            // Serialize module changes per tenant so concurrent activation and
            // deactivation requests cannot invalidate each other's dependency checks.
            Tenant::query()->whereKey($tenant->getKey())->lockForUpdate()->firstOrFail();
            $rows = TenantModule::query()
                ->where('tenant_id', $tenant->getKey())
                ->whereIn('module_name', $releasedKeys)
                ->lockForUpdate()
                ->get();
            $rowsByModule = $rows->keyBy('module_name');
            $before = $rows->where('is_active', true)->pluck('module_name')->map(fn ($key): string => (string) $key)->all();
            $requestedActive = collect($releasedKeys)
                ->filter(fn (string $key): bool => array_key_exists($key, $requested)
                    ? filter_var($requested[$key], FILTER_VALIDATE_BOOLEAN)
                    : in_array($key, $before, true))
                ->values()
                ->all();
            $requestedActiveSet = array_fill_keys($requestedActive, true);

            foreach ($requestedActive as $key) {
                $missing = collect(ModuleSetupMap::deps($key))
                    ->reject(fn (string $dependency): bool => isset($requestedActiveSet[$dependency])
                        || (! in_array($dependency, $releasedKeys, true) && in_array($dependency, $before, true)))
                    ->map(fn (string $dependency): string => $releasedLabels->get($dependency, $dependency))
                    ->values()
                    ->all();
                if ($missing !== []) {
                    $blocked[] = [
                        'key' => $key,
                        'label' => $releasedLabels->get($key, $key),
                        'missing' => $missing,
                    ];
                }
            }

            $dependentsByPrerequisite = [];
            foreach ($before as $dependentKey) {
                if (! isset($requestedActiveSet[$dependentKey])) {
                    continue;
                }

                foreach (ModuleSetupMap::deps($dependentKey) as $prerequisiteKey) {
                    if (in_array($prerequisiteKey, $before, true) && ! isset($requestedActiveSet[$prerequisiteKey])) {
                        $dependentsByPrerequisite[$prerequisiteKey][] = $releasedLabels->get($dependentKey, $dependentKey);
                    }
                }
            }
            foreach ($dependentsByPrerequisite as $key => $dependents) {
                $blockedDeactivations[] = [
                    'key' => (string) $key,
                    'label' => $releasedLabels->get($key, $key),
                    'dependents' => array_values(array_unique($dependents)),
                ];
            }

            $blockedKeys = collect($blocked)->pluck('key')->all();
            $blockedDeactivationKeys = collect($blockedDeactivations)->pluck('key')->all();
            foreach ($released as $module) {
                $key = (string) $module->key;
                $isActive = isset($requestedActiveSet[$key]);
                if ($isActive && in_array($key, $blockedKeys, true)) {
                    continue;
                }
                if (! $isActive && in_array($key, $blockedDeactivationKeys, true)) {
                    continue;
                }
                $row = $rowsByModule->get($key);

                if ($row === null) {
                    if (!$isActive) {
                        continue;
                    }

                    TenantModule::query()->create([
                        'tenant_id' => $tenant->getKey(),
                        'module_name' => $key,
                        'is_active' => true,
                        'installed_at' => $now,
                        'configured_at' => $now,
                    ]);
                    $changed++;
                    $enabled++;

                    continue;
                }

                $wasActive = (bool) $row->is_active;
                if ($wasActive === $isActive) {
                    continue;
                }

                $row->forceFill([
                    'is_active' => $isActive,
                    'installed_at' => $isActive ? ($row->installed_at ?: $now) : $row->installed_at,
                    'configured_at' => $now,
                ])->save();
                $changed++;
                $isActive ? $enabled++ : $disabled++;
            }

            $after = TenantModule::query()
                ->where('tenant_id', $tenant->getKey())
                ->whereIn('module_name', $releasedKeys)
                ->where('is_active', true)
                ->pluck('module_name')
                ->all();
            app(AuditLogger::class)->log('tenant.modules_synced', $actor, $tenant, [
                'source' => 'platform_theme_1',
                'before' => array_values($before),
                'after' => array_values($after),
                'changed' => $changed,
                'enabled' => $enabled,
                'disabled' => $disabled,
                'blocked_activations' => array_map(
                    fn (array $item): array => ['module' => $item['key'], 'missing_prerequisites' => $item['missing']],
                    $blocked,
                ),
                'blocked_deactivations' => array_map(
                    fn (array $item): array => ['prerequisite' => $item['key'], 'active_dependents' => $item['dependents']],
                    $blockedDeactivations,
                ),
            ]);
        });

        return [
            'changed' => $changed,
            'enabled' => $enabled,
            'disabled' => $disabled,
            'blocked' => $blocked,
            'blocked_deactivations' => $blockedDeactivations,
        ];
    }

    private function centralConnection(): string
    {
        return (string) config('tenancy.database.central_connection', config('database.default'));
    }
}
