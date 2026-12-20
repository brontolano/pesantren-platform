<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Filament\Pages\Auth\PlatformEditProfile;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformAccessUiTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady([
            'users', 'roles', 'permissions', 'model_has_roles', 'model_has_permissions', 'role_has_permissions', 'tenants', 'audit_logs',
        ]);
        $this->truncatePpdbTables([
            'audit_logs', 'model_has_permissions', 'model_has_roles', 'role_has_permissions', 'users', 'roles', 'permissions', 'tenants',
        ]);
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_pengguna_dan_peran_merender_surface_theme_1(): void
    {
        $admin = $this->makeUser('access-ui-admin-'.bin2hex(random_bytes(3)).'@pesantren.test', 'super_admin');

        $this->actingAs($admin)->get('/platform/users')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Platform/Users')->where('actions.create', url('/platform/users/create'))->has('roles'));
        $this->actingAs($admin)->get('/platform/roles')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Platform/Roles')->where('actions.create', url('/platform/roles/create'))->has('roles'));
        $this->actingAs($admin)->get('/platform/users/create')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Platform/UserEditor')->where('mode', 'create'));
        $this->actingAs($admin)->get('/platform/roles/create')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Platform/RoleEditor')->where('mode', 'create')->has('permissions'));
    }

    public function test_pengaturan_menu_memakai_gerbang_akses_panel_pusat_di_server(): void
    {
        $admin = $this->makeUser('menu-settings-admin-'.bin2hex(random_bytes(3)).'@pesantren.test', 'super_admin');

        $this->actingAs($admin)->get('/platform/pengaturan-menu')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Platform/MenuSettings')->where('operator.id', $admin->getKey()));

        $this->flushSession();
        $centralUserWithoutPanelAccess = $this->makeUser('menu-settings-denied-'.bin2hex(random_bytes(3)).'@pesantren.test', null);
        $this->actingAs($centralUserWithoutPanelAccess)->get('/platform/pengaturan-menu')->assertForbidden();

        $this->flushSession();
        $tenant = $this->createTestTenant('menu-settings-'.bin2hex(random_bytes(3)), 'Tenant Menu');
        $tenantUser = User::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->getKey(),
            'name' => 'Staf Tenant',
            'email' => 'menu-settings-tenant-'.bin2hex(random_bytes(3)).'@pesantren.test',
            'password' => 'kata-sandi-uji',
        ]);
        $this->actingAs($tenantUser)->get('/platform/pengaturan-menu')->assertForbidden();
    }

    public function test_email_change_request_is_recorded_before_filament_preserves_old_email(): void
    {
        $operator = $this->makeUser('profile-audit-'.bin2hex(random_bytes(3)).'@pesantren.test', 'super_admin');
        $oldEmail = $operator->email;
        Filament::setCurrentPanel('admin');
        Notification::fake();
        $this->actingAs($operator);

        Livewire::test(PlatformEditProfile::class)
            ->fillForm([
                'name' => $operator->name,
                'email' => 'profile-audit-new-'.bin2hex(random_bytes(3)).'@pesantren.test',
                'password' => null,
                'passwordConfirmation' => null,
                'currentPassword' => 'kata-sandi-uji',
            ])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($oldEmail, $operator->fresh()->email);
        $audit = AuditLog::query()
            ->where('user_id', $operator->getKey())
            ->where('action', 'platform.security.operator_profile.credentials_change_submitted')
            ->latest('created_at')
            ->firstOrFail();
        $this->assertSame(['email_change_requested'], $audit->metadata['fields']);
    }

    public function test_admin_dapat_membuat_peran_blog_dan_menugaskannya_ke_pengguna_pusat(): void
    {
        $admin = $this->makeUser('access-ui-write-'.bin2hex(random_bytes(3)).'@pesantren.test', 'super_admin');
        $roleName = 'penulis-blog-'.bin2hex(random_bytes(2));
        $this->authenticateSensitiveActions($admin);

        $this->withTestingCsrfToken()->actingAs($admin)->post('/platform/roles', [
            'name' => $roleName,
            'permissions' => ['central_blog.write', 'central_blog.preview'],
        ])->assertRedirect('/platform/roles');
        $this->assertDatabaseHas('roles', ['name' => $roleName, 'guard_name' => 'web']);
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $this->assertTrue($role->hasPermissionTo('central_blog.write'));

        $email = 'access-ui-blogger-'.bin2hex(random_bytes(3)).'@pesantren.test';
        $this->withTestingCsrfToken()->actingAs($admin)->post('/platform/users', [
            'name' => 'Penulis Blog Uji', 'email' => $email, 'password' => 'password-uji-123', 'roles' => [$roleName],
        ])->assertRedirect('/platform/users');
        $blogger = User::withoutGlobalScopes()->where('email', $email)->firstOrFail();
        $this->assertNull($blogger->tenant_id);
        $this->assertTrue($blogger->hasRole($roleName));
    }

    public function test_nama_peran_bawaan_tetap_dilarang_setelah_normalisasi(): void
    {
        $admin = $this->makeUser('access-ui-normalized-role-'.bin2hex(random_bytes(3)).'@pesantren.test', 'super_admin');
        $this->authenticateSensitiveActions($admin);

        $this->withTestingCsrfToken()->actingAs($admin)->post('/platform/roles', [
            'name' => 'SUPER_ADMIN',
            'permissions' => [],
        ])->assertSessionHasErrors('name');

        $this->assertSame(1, Role::query()->where('name', 'super_admin')->where('guard_name', 'web')->count());
    }

    public function test_akses_server_side_memisahkan_manage_users_dan_manage_roles(): void
    {
        $usersOnly = Role::findOrCreate('access-users-only-'.bin2hex(random_bytes(2)), 'web');
        $usersOnly->givePermissionTo(Permission::findOrCreate('manage_users', 'web'));
        $operator = $this->makeUser('access-ui-operator-'.bin2hex(random_bytes(3)).'@pesantren.test', null);
        $operator->assignRole($usersOnly);

        $this->actingAs($operator)->get('/platform/users')->assertOk();
        $this->actingAs($operator)->get('/platform/roles')->assertForbidden();
        $this->actingAs($operator)->get('/platform/roles/create')->assertForbidden();
    }

    public function test_operator_manage_users_tidak_dapat_menetapkan_super_admin_atau_peran_tenant(): void
    {
        $usersOnly = Role::findOrCreate('access-users-only-'.bin2hex(random_bytes(2)), 'web');
        $usersOnly->givePermissionTo(Permission::findOrCreate('manage_users', 'web'));
        $operator = $this->makeUser('access-ui-assigner-'.bin2hex(random_bytes(3)).'@pesantren.test', null);
        $operator->assignRole($usersOnly);
        $this->authenticateSensitiveActions($operator);

        foreach (['super_admin', 'admin_pesantren', 'customer_service'] as $roleName) {
            $email = 'access-ui-escalation-'.bin2hex(random_bytes(3)).'@pesantren.test';
            $this->withTestingCsrfToken()->actingAs($operator)->post('/platform/users', [
                'name' => 'Pengguna Uji',
                'email' => $email,
                'password' => 'kata-sandi-uji-123',
                'roles' => [$roleName],
            ])->assertSessionHasErrors('roles.0');

            $this->assertDatabaseMissing('users', ['email' => $email]);
        }
    }

    public function test_operator_manage_users_tidak_dapat_mengubah_atau_menghapus_akun_super_admin(): void
    {
        $usersOnly = Role::findOrCreate('access-users-only-'.bin2hex(random_bytes(2)), 'web');
        $usersOnly->givePermissionTo(Permission::findOrCreate('manage_users', 'web'));
        $operator = $this->makeUser('access-ui-operator-'.bin2hex(random_bytes(3)).'@pesantren.test', null);
        $operator->assignRole($usersOnly);
        $superAdmin = $this->makeUser('access-ui-root-'.bin2hex(random_bytes(3)).'@pesantren.test', 'super_admin');
        $this->authenticateSensitiveActions($operator);

        $this->actingAs($operator)->get('/platform/users/'.$superAdmin->getKey().'/edit')->assertForbidden();
        $this->withTestingCsrfToken()->actingAs($operator)->patch('/platform/users/'.$superAdmin->getKey(), [
            'name' => 'Diubah oleh operator',
            'email' => 'changed-root@pesantren.test',
            'roles' => ['super_admin'],
        ])->assertForbidden();
        $this->withTestingCsrfToken()->actingAs($operator)->delete('/platform/users/'.$superAdmin->getKey())->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $superAdmin->getKey(), 'email' => $superAdmin->email]);
    }

    public function test_role_manager_hanya_dapat_mendelegasikan_izin_pusat_yang_dimilikinya(): void
    {
        $managerRole = Role::findOrCreate('access-role-manager-'.bin2hex(random_bytes(2)), 'web');
        $managerRole->givePermissionTo([
            Permission::findOrCreate('manage_roles', 'web'),
            Permission::findOrCreate('manage_users', 'web'),
            Permission::findOrCreate('central_blog.write', 'web'),
        ]);
        $operator = $this->makeUser('access-ui-role-manager-'.bin2hex(random_bytes(3)).'@pesantren.test', null);
        $operator->assignRole($managerRole);
        $this->authenticateSensitiveActions($operator);

        $sanctumOnlyPublish = Permission::findOrCreate('central_blog.publish', 'sanctum');
        $operator->permissions()->attach($sanctumOnlyPublish->getKey());

        $crossGuardRoleName = 'access-ui-cross-guard-'.bin2hex(random_bytes(2));
        $this->withTestingCsrfToken()->actingAs($operator)->post('/platform/roles', [
            'name' => $crossGuardRoleName,
            'permissions' => ['central_blog.publish'],
        ])->assertSessionHasErrors('permissions.0');
        $this->assertDatabaseMissing('roles', ['name' => $crossGuardRoleName, 'guard_name' => 'web']);

        $blockedRoleName = 'access-ui-escalated-'.bin2hex(random_bytes(2));
        $this->withTestingCsrfToken()->actingAs($operator)->post('/platform/roles', [
            'name' => $blockedRoleName,
            'permissions' => ['manage_users'],
        ])->assertSessionHasErrors('permissions.0');
        $this->assertDatabaseMissing('roles', ['name' => $blockedRoleName]);

        $safeRoleName = 'access-ui-blog-writer-'.bin2hex(random_bytes(2));
        $this->withTestingCsrfToken()->actingAs($operator)->post('/platform/roles', [
            'name' => $safeRoleName,
            'permissions' => ['central_blog.write'],
        ])->assertRedirect('/platform/roles');
        $this->assertDatabaseHas('roles', ['name' => $safeRoleName, 'guard_name' => 'web']);

        $targetEmail = 'access-ui-blog-writer-'.bin2hex(random_bytes(3)).'@pesantren.test';
        $this->withTestingCsrfToken()->actingAs($operator)->post('/platform/users', [
            'name' => 'Penulis Uji',
            'email' => $targetEmail,
            'password' => 'kata-sandi-uji-123',
            'roles' => [$safeRoleName],
        ])->assertRedirect('/platform/users');

        $this->assertTrue(User::withoutGlobalScopes()->where('email', $targetEmail)->firstOrFail()->hasRole($safeRoleName));
    }

    public function test_role_manager_tidak_dapat_mengubah_peran_bawaan(): void
    {
        $managerRole = Role::findOrCreate('access-role-manager-'.bin2hex(random_bytes(2)), 'web');
        $managerRole->givePermissionTo([
            Permission::findOrCreate('manage_roles', 'web'),
            Permission::findOrCreate('central_blog.write', 'web'),
        ]);
        $operator = $this->makeUser('access-ui-role-manager-'.bin2hex(random_bytes(3)).'@pesantren.test', null);
        $operator->assignRole($managerRole);
        $builtinRole = Role::findByName('admin_pesantren', 'web');

        $this->actingAs($operator)->get('/platform/roles/'.$builtinRole->getKey().'/edit')->assertForbidden();
    }

    public function test_panel_pusat_membatasi_peran_dan_izin_ke_guard_web(): void
    {
        $admin = $this->makeUser('access-ui-guard-'.bin2hex(random_bytes(3)).'@pesantren.test', 'super_admin');
        $this->authenticateSensitiveActions($admin);
        $roleName = 'access-sanctum-only-'.bin2hex(random_bytes(2));
        $sanctumRole = Role::create(['name' => $roleName, 'guard_name' => 'sanctum']);
        $sanctumPermission = Permission::create(['name' => $roleName.'-permission', 'guard_name' => 'sanctum']);
        $webRole = Role::create(['name' => 'access-web-kept-'.bin2hex(random_bytes(2)), 'guard_name' => 'web']);
        $target = User::withoutGlobalScopes()->create([
            'name' => 'Akun Lintas Guard', 'email' => 'access-ui-cross-'.bin2hex(random_bytes(3)).'@pesantren.test',
            'password' => 'kata-sandi-uji', 'tenant_id' => null,
        ]);
        $target->roles()->attach($sanctumRole->getKey());

        $this->actingAs($admin)->get('/platform/roles')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Platform/Roles')
            ->where('roles.data', fn ($roles): bool => collect($roles)->every(fn (array $role): bool => $role['name'] !== $roleName)));
        $this->actingAs($admin)->get('/platform/roles/'.$sanctumRole->getKey().'/edit')->assertNotFound();
        $this->withTestingCsrfToken()->actingAs($admin)->patch('/platform/roles/'.$sanctumRole->getKey(), [
            'name' => $roleName.'-changed', 'permissions' => [],
        ])->assertNotFound();
        $this->withTestingCsrfToken()->actingAs($admin)->delete('/platform/roles/'.$sanctumRole->getKey())->assertNotFound();

        $this->actingAs($admin)->get('/platform/users/'.$target->getKey().'/edit')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Platform/UserEditor')
            ->where('record.roles', []));
        $this->withTestingCsrfToken()->actingAs($admin)->patch('/platform/users/'.$target->getKey(), [
            'name' => $target->name, 'email' => $target->email, 'password' => null, 'roles' => [$webRole->name],
        ])->assertRedirect('/platform/users');
        $this->assertDatabaseHas('model_has_roles', [
            'role_id' => $sanctumRole->getKey(), 'model_type' => User::class, 'model_id' => $target->getKey(),
        ]);
        $this->assertDatabaseHas('model_has_roles', [
            'role_id' => $webRole->getKey(), 'model_type' => User::class, 'model_id' => $target->getKey(),
        ]);

        $email = 'access-ui-cross-guard-'.bin2hex(random_bytes(3)).'@pesantren.test';
        $this->withTestingCsrfToken()->actingAs($admin)->post('/platform/users', [
            'name' => 'Pengguna Guard Uji', 'email' => $email, 'password' => 'kata-sandi-uji-123', 'roles' => [$roleName],
        ])->assertSessionHasErrors('roles.0');
        $this->assertDatabaseMissing('users', ['email' => $email]);

        $createdRoleName = 'access-web-role-'.bin2hex(random_bytes(2));
        $this->withTestingCsrfToken()->actingAs($admin)->post('/platform/roles', [
            'name' => $createdRoleName, 'permissions' => [$sanctumPermission->name],
        ])->assertSessionHasErrors('permissions.0');
        $this->assertDatabaseMissing('roles', ['name' => $createdRoleName, 'guard_name' => 'web']);
    }

    public function test_mutasi_pengguna_dan_peran_dicatat_di_ledger_pusat_tanpa_kredensial(): void
    {
        $admin = $this->makeUser('access-ui-audit-'.bin2hex(random_bytes(3)).'@pesantren.test', 'super_admin');
        $roleName = 'audit-role-'.bin2hex(random_bytes(3));
        $updatedRoleName = $roleName.'-updated';
        $this->authenticateSensitiveActions($admin);

        $this->withTestingCsrfToken()->actingAs($admin)->post('/platform/roles', [
            'name' => $roleName,
            'permissions' => ['central_blog.write'],
        ])->assertRedirect('/platform/roles');
        $role = Role::query()->where('name', $roleName)->firstOrFail();

        $this->withTestingCsrfToken()->actingAs($admin)->patch('/platform/roles/'.$role->getKey(), [
            'name' => $updatedRoleName,
            'permissions' => ['central_blog.write', 'central_blog.preview'],
        ])->assertRedirect('/platform/roles');
        $role = $role->fresh();

        $email = 'access-ui-audited-user-'.bin2hex(random_bytes(3)).'@pesantren.test';
        $name = 'Pengguna Audit Uji';
        $password = 'synthetic-audit-password-'.bin2hex(random_bytes(4));
        $updatedPassword = 'synthetic-updated-password-'.bin2hex(random_bytes(4));
        $this->withTestingCsrfToken()->actingAs($admin)->post('/platform/users', [
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'roles' => [$updatedRoleName],
        ])->assertRedirect('/platform/users');
        $user = User::withoutGlobalScopes()->where('email', $email)->firstOrFail();

        $this->withTestingCsrfToken()->actingAs($admin)->patch('/platform/users/'.$user->getKey(), [
            'name' => 'Pengguna Audit Diperbarui',
            'email' => $email,
            'password' => $updatedPassword,
            'roles' => [$updatedRoleName],
        ])->assertRedirect('/platform/users');

        $this->withTestingCsrfToken()->actingAs($admin)->delete('/platform/users/'.$user->getKey())->assertRedirect('/platform/users');
        $this->withTestingCsrfToken()->actingAs($admin)->delete('/platform/roles/'.$role->getKey())->assertRedirect('/platform/roles');

        $logs = AuditLog::query()->whereIn('action', [
            'platform_role.created', 'platform_role.updated', 'platform_role.deleted',
            'platform_user.created', 'platform_user.updated', 'platform_user.deleted',
        ])->orderBy('id')->get()->keyBy('action');

        $this->assertCount(6, $logs);
        foreach ($logs as $log) {
            $this->assertNull($log->tenant_id);
            $this->assertSame((int) $admin->getKey(), (int) $log->user_id);
        }
        $this->assertSame((int) $role->getKey(), (int) $logs['platform_role.created']->subject_id);
        $this->assertSame([$updatedRoleName], $logs['platform_user.created']->metadata['roles']);
        $this->assertSame(['central_blog.preview', 'central_blog.write'], $logs['platform_role.updated']->metadata['permissions_after']);
        $this->assertContains('password', $logs['platform_user.updated']->metadata['changed_fields']);
        $this->assertSame((int) $user->getKey(), (int) $logs['platform_user.deleted']->subject_id);
        $this->assertSame((int) $role->getKey(), (int) $logs['platform_role.deleted']->subject_id);

        $serializedMetadata = json_encode($logs->pluck('metadata')->all(), JSON_THROW_ON_ERROR);
        foreach ([$email, $name, $password, $updatedPassword] as $privateValue) {
            $this->assertStringNotContainsString($privateValue, $serializedMetadata);
        }
    }

    private function makeUser(string $email, ?string $role): User
    {
        $user = User::withoutGlobalScopes()->create([
            'name' => 'Admin Akses Uji', 'email' => $email, 'password' => 'kata-sandi-uji', 'tenant_id' => null,
        ]);
        if ($role !== null) {
            $user->assignRole($role);
        }

        return $user;
    }

    private function authenticateSensitiveActions(User $operator): void
    {
        $this->from('/platform')->actingAs($operator)->withTestingCsrfToken()
            ->post('/platform/security/step-up/verify', ['current_password' => 'kata-sandi-uji'])
            ->assertRedirect('/platform');
    }
}
