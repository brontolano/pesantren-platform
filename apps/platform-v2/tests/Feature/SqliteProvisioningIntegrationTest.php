<?php

namespace Tests\Feature;

use App\Mail\TenantAdminInvitationMail;
use App\Models\Organization;
use App\Models\PlatformOperator;
use App\Models\TenantDomain;
use App\Services\Provisioning\TenantProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class SqliteProvisioningIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_sqlite_provisioning_creates_a_tenant_and_sends_an_invitation(): void
    {
        if (DB::connection('central')->getDriverName() !== 'sqlite') {
            $this->markTestSkipped('This integration test requires the isolated SQLite test database.');
        }

        $storageRoot = 'framework/sqlite-provisioning-test-'.Str::uuid();
        config(['tenancy.storage_root' => $storageRoot]);
        Mail::fake();

        $operator = PlatformOperator::query()->create([
            'name' => 'Operator Integrasi SQLite',
            'email' => 'operator-'.bin2hex(random_bytes(4)).'@example.test',
            'password' => 'correct-password',
            'is_active' => true,
        ]);
        $organization = Organization::query()->create([
            'name' => 'Pondok SQLite Fiktif',
            'slug' => 'pondok-sqlite-'.bin2hex(random_bytes(4)),
            'organization_type' => 'pesantren',
            'canonical_domain' => 'sqlite-'.bin2hex(random_bytes(4)).'.test',
            'first_admin_email' => 'admin@example.invalid',
        ]);
        TenantDomain::query()->create(['organization_id' => $organization->id, 'domain' => $organization->canonical_domain, 'is_canonical' => true, 'verified_at' => now()]);

        try {
            $result = app(TenantProvisioningService::class)->retry($organization, $organization->provisioning_key, $operator);

            $this->assertSame('ready', $result->setup_state);
            $this->assertFileExists($result->tenant_database_name);
            $this->assertTrue(Schema::connection('tenant')->hasTable('tenant_admins'));
            $this->assertDatabaseHas('platform_invitations', [
                'organization_id' => $result->id,
                'email' => 'admin@example.invalid',
            ], 'central');
            $this->assertDatabaseHas('audit_events', [
                'organization_id' => $result->id,
                'event' => 'organization.setup_ready',
            ], 'central');
            Mail::assertSent(TenantAdminInvitationMail::class);
        } finally {
            DB::purge('tenant');
            File::deleteDirectory(storage_path($storageRoot));
        }
    }
}
