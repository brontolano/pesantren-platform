<?php

namespace App\Providers;

use App\Services\Provisioning\PostgresTenantDatabaseProvisioner;
use App\Services\Provisioning\SqliteTenantDatabaseProvisioner;
use App\Services\Provisioning\TenantDatabaseProvisioner;
use App\Services\Support\ClamAvSupportAttachmentScanner;
use App\Services\Support\SupportAttachmentScanner;
use App\Services\Tenancy\DomainTxtRecordResolver;
use App\Services\Tenancy\NativeDomainTxtRecordResolver;
use App\Support\ProductionRuntimeGuard;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TenantDatabaseProvisioner::class, function (): TenantDatabaseProvisioner {
            if (config('database.connections.central.driver') === 'sqlite') {
                return app(SqliteTenantDatabaseProvisioner::class);
            }

            return app(PostgresTenantDatabaseProvisioner::class);
        });
        $this->app->bind(SupportAttachmentScanner::class, ClamAvSupportAttachmentScanner::class);
        $this->app->bind(DomainTxtRecordResolver::class, NativeDomainTxtRecordResolver::class);
    }

    public function boot(): void
    {
        app(ProductionRuntimeGuard::class)->assertSafe();
    }
}
