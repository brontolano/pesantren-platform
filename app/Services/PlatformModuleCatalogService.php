<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ModuleRegistry;
use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Support\ModuleCatalogMetadata;
use App\Support\ModuleSetupMap;
use Illuminate\Support\Facades\DB;

final class PlatformModuleCatalogService
{
    /** @var list<string> */
    public const STATUSES = ['released', 'pilot', 'development', 'planned', 'unsupported'];

    /** @return list<array{value:string,label:string,description:string}> */
    public function statusOptions(): array
    {
        return [
            ['value' => 'released', 'label' => 'Tersedia', 'description' => 'Bisa diaktifkan per tenant sesuai kebijakan.'],
            ['value' => 'pilot', 'label' => 'Pilot terbatas', 'description' => 'Hanya untuk tenant pilot yang disepakati; belum tersedia untuk aktivasi umum.'],
            ['value' => 'development', 'label' => 'Dalam pengembangan', 'description' => 'Belum dirilis; hanya dapat dilihat pada sandbox pengembangan.'],
            ['value' => 'planned', 'label' => 'Direncanakan', 'description' => 'Ada di roadmap, tetapi belum tersedia untuk aktivasi.'],
            ['value' => 'unsupported', 'label' => 'Belum didukung', 'description' => 'Belum ada jalur dukungan/aktivasi yang disetujui.'],
        ];
    }

    /** @return list<array<string, mixed>> */
    public function catalog(): array
    {
        $registry = ModuleRegistry::query()->orderBy('sort')->get();
        $labels = $registry->mapWithKeys(fn (ModuleRegistry $module): array => [(string) $module->key => (string) $module->label]);
        $activeTenantIds = TenantModule::query()
            ->where('is_active', true)
            ->get(['tenant_id', 'module_name'])
            ->groupBy('module_name');
        $tenantIds = $activeTenantIds->flatten(1)->pluck('tenant_id')->filter()->unique()->values();
        $tenants = $tenantIds->isEmpty()
            ? collect()
            : Tenant::query()->whereIn('id', $tenantIds->all())->orderBy('name')->get(['id', 'name', 'status'])->keyBy('id');

        return $registry->map(function (ModuleRegistry $module) use ($activeTenantIds, $tenants, $labels): array {
            $tenantRows = $activeTenantIds->get($module->key, collect())
                ->map(fn (TenantModule $tenantModule): ?array => $tenants->get($tenantModule->tenant_id) ? [
                    'id' => (string) $tenantModule->tenant_id,
                    'name' => (string) $tenants->get($tenantModule->tenant_id)->name,
                    'status' => (string) ($tenants->get($tenantModule->tenant_id)->status ?: 'registered'),
                ] : null)
                ->filter()
                ->values();
            $dependencies = ModuleSetupMap::deps((string) $module->key);
            $requiredSteps = ModuleSetupMap::MAP[(string) $module->key]['wajib'] ?? [];
            $metadata = ModuleCatalogMetadata::for((string) $module->key);

            return [
                'id' => (int) $module->getKey(),
                'key' => (string) $module->key,
                'label' => (string) $module->label,
                'status' => (string) $module->status,
                'status_label' => $this->statusLabel((string) $module->status),
                'version' => (string) ($module->version ?: '1.0.0'),
                'availability_note' => $module->availability_note,
                'is_core' => (bool) $module->is_core,
                ...$metadata,
                'prerequisites' => array_values(array_map(
                    fn (string $key): string => $labels->get($key, $key),
                    $dependencies,
                )),
                'required_steps' => array_values($requiredSteps),
                'affected_tenants' => [
                    'count' => $tenantRows->count(),
                    'items' => $tenantRows->take(50)->values()->all(),
                    'truncated' => $tenantRows->count() > 50,
                ],
            ];
        })->values()->all();
    }

    /** @param array{status:string,version:string,availability_note:?string} $data */
    public function update(ModuleRegistry $module, array $data, User $actor): ModuleRegistry
    {
        $centralConnection = (string) config('tenancy.database.central_connection', config('database.default'));

        return DB::connection($centralConnection)->transaction(function () use ($module, $data, $actor): ModuleRegistry {
            $current = ModuleRegistry::query()
                ->whereKey($module->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ((bool) $current->is_core && $data['status'] !== 'released') {
                throw new \InvalidArgumentException('Modul inti harus tetap berstatus tersedia.');
            }

            $before = [
                'status' => (string) $current->status,
                'version' => (string) ($current->version ?: '1.0.0'),
                'availability_note' => $current->availability_note,
            ];
            $current->forceFill([
                'status' => $data['status'],
                'version' => $data['version'],
                'availability_note' => $data['availability_note'],
            ])->save();

            $affectedCount = TenantModule::query()
                ->where('module_name', $current->key)
                ->where('is_active', true)
                ->count();
            app(AuditLogger::class)->log('module_registry.updated', $actor, $current, [
                'before' => $before,
                'after' => [
                    'status' => (string) $current->status,
                    'version' => (string) $current->version,
                    'availability_note' => $current->availability_note,
                ],
                'affected_tenant_count' => $affectedCount,
                'dependencies' => ModuleSetupMap::deps((string) $current->key),
            ]);

            return $current->fresh();
        });
    }

    public function statusLabel(string $status): string
    {
        $option = collect($this->statusOptions())->firstWhere('value', $status);

        return is_array($option) ? (string) $option['label'] : ucfirst($status);
    }
}
