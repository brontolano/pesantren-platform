<?php

namespace Tests\Feature;

use App\Models\User;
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
            'users', 'roles', 'permissions', 'model_has_roles', 'model_has_permissions', 'role_has_permissions', 'tenants',
        ]);
        $this->truncatePpdbTables([
            'model_has_permissions', 'model_has_roles', 'role_has_permissions', 'users', 'roles', 'permissions', 'tenants',
        ]);
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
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

    public function test_admin_dapat_membuat_peran_blog_dan_menugaskannya_ke_pengguna_pusat(): void
    {
        $admin = $this->makeUser('access-ui-write-'.bin2hex(random_bytes(3)).'@pesantren.test', 'super_admin');
        $roleName = 'penulis-blog-'.bin2hex(random_bytes(2));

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
}
