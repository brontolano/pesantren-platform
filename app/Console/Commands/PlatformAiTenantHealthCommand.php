<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\PlatformTenantAiProviderHealthService;
use Illuminate\Console\Command;
use Modules\AI\Models\AiTenantProviderConfig;

/** Probe kesehatan provider AI mandiri terdaftar tanpa inferensi. */
class PlatformAiTenantHealthCommand extends Command
{
    protected $signature = 'platform:ai-tenant-health {--tenant= : Batasi ke ID tenant tertentu}';

    protected $description = 'Periksa kesehatan provider AI mandiri tenant dan simpan status terakhir';

    public function handle(PlatformTenantAiProviderHealthService $service): int
    {
        $query = AiTenantProviderConfig::query()->with('tenant')->orderBy('tenant_id');

        if (($tenantId = trim((string) $this->option('tenant'))) !== '') {
            $query->where('tenant_id', $tenantId);
        }

        $configs = $query->get();
        if ($configs->isEmpty()) {
            $this->info('Belum ada konfigurasi provider AI tenant.');

            return self::SUCCESS;
        }

        $rows = [];
        $failed = 0;

        foreach ($configs as $config) {
            $reading = $service->check($config);
            $status = (string) $reading['status'];
            $failed += $status === 'error' ? 1 : 0;
            $rows[] = [
                (string) ($config->tenant?->name ?: $config->tenant_id),
                (string) $config->tenant_id,
                $status,
                (string) $reading['detail'],
            ];
        }

        $this->table(['Tenant', 'ID', 'Status', 'Detail'], $rows);

        if ($failed > 0) {
            $this->error("{$failed} provider AI tenant gagal diprobe.");

            return self::FAILURE;
        }

        $this->info('Probe provider AI tenant selesai.');

        return self::SUCCESS;
    }
}
