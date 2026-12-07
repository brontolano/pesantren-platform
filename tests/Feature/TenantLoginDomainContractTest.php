<?php

namespace Tests\Feature;

use Tests\TestCase;

class TenantLoginDomainContractTest extends TestCase
{
    public function test_login_dan_panel_memakai_batas_domain_terverifikasi(): void
    {
        $guard = (string) file_get_contents(base_path('app/Support/TenantLoginDomain.php'));
        $login = (string) file_get_contents(base_path('app/Http/Controllers/Auth/StaffLoginController.php'));
        $launcher = (string) file_get_contents(base_path('app/Http/Controllers/LauncherController.php'));
        $panel = (string) file_get_contents(base_path('app/Providers/Filament/TenantPanelProvider.php'));
        $middleware = (string) file_get_contents(base_path('app/Http/Middleware/EnsureTenantLoginDomain.php'));

        $this->assertStringContainsString("['subdomain', 'website', 'sistem']", $guard);
        $this->assertStringContainsString('filled($domain->verified_at)', $guard);
        $this->assertStringContainsString('TenantLoginDomain::resolve(request())', $login);
        $this->assertStringContainsString('TenantLoginDomain::resolve($request)', $login);
        $this->assertStringContainsString('TenantLoginDomain::resolve(request())', $launcher);
        $this->assertStringContainsString('EnsureTenantLoginDomain::class', $panel);
        $this->assertStringContainsString('TenantLoginDomain::resolve($request)', $middleware);
    }
}
