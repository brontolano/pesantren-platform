<?php

namespace Tests\Feature;

use App\Mail\TenantAdminInvitationMail;
use App\Models\Organization;
use App\Models\PlatformOperator;
use App\Models\TenantDomain;
use App\Services\Provisioning\TenantProvisioningService;
use App\Services\Tenancy\TenantConnection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PostgresProvisioningIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_postgres_provisioning_creates_a_tenant_database_migrates_and_invites_once(): void
    {
        if (DB::connection('central')->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('This integration test requires the disposable PostgreSQL test database.');
        }

        config([
            'database.connections.provisioner.username' => 'platform_v2_provisioner',
            'database.connections.provisioner.password' => 'ci-only-password',
            'database.connections.provisioner.url' => 'pgsql://platform_v2_provisioner:ci-only-password@127.0.0.1:5432/postgres',
        ]);
        DB::purge('provisioner');

        $provisionerIdentity = DB::connection('provisioner')->selectOne(
            'SELECT current_user AS username, rolsuper, rolcreaterole, rolcreatedb FROM pg_roles WHERE rolname = current_user',
        );
        $this->assertSame('platform_v2_provisioner', config('database.connections.provisioner.username'));
        $this->assertSame('platform_v2_provisioner', DB::connection('provisioner')->getConfig('username'));
        $this->assertSame('platform_v2_provisioner', $provisionerIdentity->username);
        $this->assertFalse($provisionerIdentity->rolsuper);
        $this->assertTrue($provisionerIdentity->rolcreaterole);
        $this->assertTrue($provisionerIdentity->rolcreatedb);

        config(['tenancy.database_prefix' => 'po_v2_it_']);
        Mail::fake();

        $operator = PlatformOperator::query()->create([
            'name' => 'Operator Integrasi',
            'email' => 'operator-'.bin2hex(random_bytes(4)).'@example.test',
            'password' => 'correct-password',
            'is_active' => true,
        ]);
        $organization = Organization::query()->create([
            'name' => 'Pondok Integrasi Fiktif',
            'slug' => 'pondok-integrasi-'.bin2hex(random_bytes(4)),
            'organization_type' => 'pesantren',
            'canonical_domain' => 'integrasi-'.bin2hex(random_bytes(4)).'.test',
            'first_admin_email' => 'admin@example.invalid',
        ]);
        TenantDomain::query()->create(['organization_id' => $organization->id, 'domain' => $organization->canonical_domain, 'is_canonical' => true, 'verified_at' => now()]);
        $suffix = str_replace('-', '', (string) $organization->getKey());
        $database = 'po_v2_it_'.$suffix;
        $username = 'po_v2_it_u_'.$suffix;

        try {
            $result = app(TenantProvisioningService::class)->retry($organization, $organization->provisioning_key, $operator);
            $this->assertSame('ready', $result->setup_state);
            $this->assertNotEmpty($result->databasePassword());
            $identity = DB::connection('tenant')->selectOne('SELECT current_user, current_database()');
            $this->assertSame($username, $identity->current_user);
            $this->assertSame($database, $identity->current_database);
            $this->assertTrue(Schema::connection('tenant')->hasTable('tenant_admins'));
            config(['tenancy.testing_driver' => 'pgsql']);
            app(TenantConnection::class)->forOrganization($result);
            $runtimeIdentity = DB::connection('tenant')->selectOne('SELECT current_user, current_database()');
            $this->assertSame($username, $runtimeIdentity->current_user);
            $this->assertSame($database, $runtimeIdentity->current_database);
            $membership = DB::connection('provisioner')->selectOne(
                "SELECT pg_has_role(current_user, ?, 'SET') AS can_set_tenant_role",
                [$username],
            );
            $this->assertFalse($membership->can_set_tenant_role);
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

            $provisioner = DB::connection('provisioner');
            $canDropDatabase = preg_match('/^[a-zA-Z_][a-zA-Z0-9_]{0,62}$/', $database)
                && preg_match('/^[a-zA-Z_][a-zA-Z0-9_]{0,62}$/', $username);

            if ($canDropDatabase) {
                $provisioner->unprepared('GRANT "'.$username.'" TO CURRENT_USER WITH SET TRUE, INHERIT FALSE');

                try {
                    $provisioner->unprepared('SET ROLE "'.$username.'"');
                    $provisioner->unprepared('DROP DATABASE IF EXISTS "'.$database.'" WITH (FORCE)');
                } finally {
                    $provisioner->unprepared('RESET ROLE');
                    $provisioner->unprepared('REVOKE "'.$username.'" FROM CURRENT_USER');
                }
            }

            if (preg_match('/^[a-zA-Z_][a-zA-Z0-9_]{0,62}$/', $username)) {
                $provisioner->statement('DROP ROLE IF EXISTS "'.$username.'"');
            }
        }
    }
}
