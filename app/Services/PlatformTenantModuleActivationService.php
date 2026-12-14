<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ModuleRegistry;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class PlatformTenantModuleActivationService
{
    /** @return list<array{key:string,label:string,status:string,is_core:bool,active:bool,installed_at:?string,editable:bool}> */
    public function catalog(Tenant $tenant): array
    {
        $active = TenantModule::query()
            ->where('tenant_id', $tenant->getKey())
            ->get(['module_name', 'is_active', 'installed_at'])
            ->keyBy('module_name');

        return ModuleRegistry::query()
            ->orderBy('sort')
            ->get()
            ->map(function (ModuleRegistry $module) use ($active): array {
                $row = $active->get($module->key);
                $isCore = (bool) $module->is_core;
                $isReleased = $module->status === 'released';

                return [
                    'key' => (string) $module->key,
                    'label' => (string) $module->label,
                    'status' => (string) $module->status,
                    'is_core' => $isCore,
                    'active' => $isCore || ($isReleased && (bool) ($row?->is_active)),
                    'installed_at' => $row?->installed_at?->toIso8601String(),
                    'editable' => ! $isCore && $isReleased,
                ];
            })
            ->values()
            ->all();
    }

    /** @param array<string, mixed> $requested */
    /** @return array{changed:int,enabled:int,disabled:int} */
    public function sync(Tenant $tenant, array $requested, User $actor): array
    {
        $released = ModuleRegistry::query()
            ->where('is_core', false)
            ->where('status', 'released')
            ->orderBy('sort')
            ->get();
        $releasedKeys = $released->pluck('key')->all();
        $before = TenantModule::query()
            ->where('tenant_id', $tenant->getKey())
            ->whereIn('module_name', $releasedKeys)
            ->where('is_active', true)
            ->pluck('module_name')
            ->all();
        $now = now();
        $changed = 0;
        $enabled = 0;
        $disabled = 0;

        DB::connection($this->centralConnection())->transaction(function () use ($released, $requested, $tenant, $now, &$changed, &$enabled, &$disabled): void {
            foreach ($released as $module) {
                $key = (string) $module->key;
                $isActive = filter_var($requested[$key] ?? false, FILTER_VALIDATE_BOOLEAN);
                $row = TenantModule::query()
                    ->where('tenant_id', $tenant->getKey())
                    ->where('module_name', $key)
                    ->first();

                if ($row === null) {
                    if (! $isActive) {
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
        });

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
        ]);

        return compact('changed', 'enabled', 'disabled');
    }

    private function centralConnection(): string
    {
        return (string) config('tenancy.database.central_connection', config('database.default'));
    }
}
