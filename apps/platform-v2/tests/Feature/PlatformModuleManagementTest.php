<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\ModuleCatalogItem;
use App\Models\Organization;
use App\Models\PlatformOperator;
use App\Models\TenantModuleEntitlement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformModuleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_can_enable_disable_and_idempotently_manage_an_organization_module(): void
    {
        $operator = PlatformOperator::query()->create([
            'name' => 'Operator Uji',
            'email' => 'operator-modul@example.test',
            'password' => 'test-password',
            'is_active' => true,
        ]);
        $organization = $this->organization();
        $module = ModuleCatalogItem::query()->create([
            'key' => 'directory',
            'name' => 'Direktori',
            'description' => 'Ringkasan ruang kerja organisasi.',
            'available' => true,
            'implemented' => true,
        ]);

        $route = route('platform.organizations.modules.update', [$organization, $module]);

        $this->actingAs($operator, 'platform')->put($route, ['enabled' => true])->assertRedirect();
        $this->actingAs($operator, 'platform')->put($route, ['enabled' => true])->assertRedirect();

        $this->assertSame(1, TenantModuleEntitlement::query()
            ->where('organization_id', $organization->id)
            ->where('module_catalog_item_id', $module->id)
            ->count());
        $this->assertSame(1, AuditEvent::query()->where('event', 'organization.module_enabled')->count());

        $this->actingAs($operator, 'platform')->put($route, ['enabled' => false])->assertRedirect();

        $this->assertDatabaseMissing('tenant_module_entitlements', [
            'organization_id' => $organization->id,
            'module_catalog_item_id' => $module->id,
        ], 'central');
        $this->assertDatabaseHas('audit_events', [
            'event' => 'organization.module_disabled',
            'organization_id' => $organization->id,
        ], 'central');
    }

    public function test_unimplemented_modules_and_required_identity_cannot_be_activated_or_disabled(): void
    {
        $operator = PlatformOperator::query()->create([
            'name' => 'Operator Uji',
            'email' => 'operator-modul-b@example.test',
            'password' => 'test-password',
            'role' => 'owner',
            'is_active' => true,
        ]);
        $organization = $this->organization();
        $identity = ModuleCatalogItem::query()->create([
            'key' => 'identity',
            'name' => 'Identitas',
            'description' => 'Modul wajib.',
            'available' => true,
            'implemented' => true,
        ]);
        $unimplemented = ModuleCatalogItem::query()->create([
            'key' => 'ppdb',
            'name' => 'PPDB',
            'description' => 'Belum tersedia.',
            'available' => false,
            'implemented' => false,
        ]);

        $this->actingAs($operator, 'platform')
            ->put(route('platform.organizations.modules.update', [$organization, $unimplemented]), ['enabled' => true])
            ->assertStatus(409);
        $this->actingAs($operator, 'platform')
            ->put(route('platform.organizations.modules.update', [$organization, $identity]), ['enabled' => false])
            ->assertStatus(409);
        $this->actingAs($operator, 'platform')
            ->put(route('platform.modules.availability', $unimplemented), ['available' => true])
            ->assertStatus(409);
        $this->actingAs($operator, 'platform')
            ->put(route('platform.modules.availability', $identity), ['available' => false])
            ->assertStatus(409);

        $this->assertDatabaseMissing('tenant_module_entitlements', [
            'organization_id' => $organization->id,
            'module_catalog_item_id' => $unimplemented->id,
        ], 'central');
    }

    private function organization(): Organization
    {
        return Organization::query()->create([
            'name' => 'Pondok Modul Uji',
            'slug' => 'pondok-modul-uji',
            'organization_type' => 'pesantren',
            'canonical_domain' => 'modul-uji.example.test',
            'first_admin_email' => 'admin@modul-uji.example.test',
            'setup_state' => 'ready',
            'service_state' => 'active',
        ]);
    }
}
