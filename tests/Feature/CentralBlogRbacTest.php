<?php

namespace Tests\Feature;

use App\Filament\Platform\Pages\PlatformDashboard;
use App\Filament\Pages\PlatformMediaStorageSettings;
use App\Filament\Resources\CentralArticles\CentralArticleResource;
use App\Filament\Resources\CentralMediaFiles\CentralMediaFileResource;
use App\Filament\Resources\CentralMediaUploadAttempts\CentralMediaUploadAttemptResource;
use App\Models\CentralArticle;
use App\Models\User;
use App\Support\CentralBlogAccess;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class CentralBlogRbacTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'central_articles',
            'roles', 'permissions', 'model_has_roles', 'model_has_permissions', 'role_has_permissions',
        ]);
        if (! Schema::connection('pgsql')->hasTable('central_articles')) {
            $this->ensurePpdbTestingSchemaReady(['central_articles']);
        }
        $this->truncatePpdbTables([
            'model_has_permissions', 'model_has_roles', 'central_articles',
            'domains', 'tenants', 'users', 'role_has_permissions', 'roles', 'permissions',
        ]);

        foreach (CentralBlogAccess::permissions() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_izin_blog_pusat_membuka_panel_dan_membatasi_aksi_editorial(): void
    {
        $writer = $this->centralUser('writer@platform.test', [CentralBlogAccess::WRITE, CentralBlogAccess::PREVIEW]);
        $publisher = $this->centralUser('publisher@platform.test', [CentralBlogAccess::PUBLISH]);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->assertTrue($writer->canAccessPanel(app('filament')->getPanel('admin')));
        $this->actingAs($writer);
        $this->assertFalse(PlatformDashboard::canAccess());
        $this->assertTrue(CentralArticleResource::canAccess());
        $this->assertTrue(CentralArticleResource::canCreate());
        $this->assertTrue(CentralMediaFileResource::canCreate());
        $this->assertTrue(CentralMediaUploadAttemptResource::canAccess());
        $this->assertFalse(PlatformMediaStorageSettings::canAccess());

        $this->actingAs($publisher);
        $this->assertTrue(CentralArticleResource::canAccess());
        $this->assertFalse(CentralArticleResource::canCreate());
        $this->assertFalse(CentralMediaFileResource::canCreate());
        $this->assertFalse(CentralMediaUploadAttemptResource::canAccess());
    }

    public function test_superadmin_pusat_punya_akses_penuh_dan_superadmin_tenant_tetap_ditolak(): void
    {
        $platform = $this->centralUser('super@platform.test');
        $superAdmin = Role::findOrCreate('super_admin', 'web');
        $platform->assignRole($superAdmin);

        $this->actingAs($platform);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->assertTrue(CentralBlogAccess::can($platform, CentralBlogAccess::WRITE));
        $this->assertTrue(CentralBlogAccess::can($platform, CentralBlogAccess::PREVIEW));
        $this->assertTrue(CentralBlogAccess::can($platform, CentralBlogAccess::PUBLISH));
        $this->assertTrue(PlatformMediaStorageSettings::canAccess());

        $tenant = $this->createTestTenant('blog-rbac-tenant', 'Tenant Blog RBAC', 'blog-rbac-tenant.localhost');
        $tenantSuper = User::withoutGlobalScopes()->create([
            'name' => 'Super Tenant',
            'email' => 'super@tenant.test',
            'password' => 'kata-sandi-uji',
            'tenant_id' => $tenant->id,
        ]);
        $tenantSuper->assignRole($superAdmin);

        $this->assertFalse(CentralBlogAccess::can($tenantSuper, CentralBlogAccess::WRITE));
        $this->assertFalse($tenantSuper->canAccessPanel(app('filament')->getPanel('admin')));
    }

    public function test_preview_url_menerima_akun_dengan_izin_preview(): void
    {
        $article = CentralArticle::query()->create([
            'title' => 'Draf Berizin',
            'slug' => 'draf-berizin',
            'content' => 'Isi privat.',
            'status' => 'draft',
        ]);
        $previewer = $this->centralUser('previewer@platform.test', [CentralBlogAccess::PREVIEW]);
        $this->actingAs($previewer);

        $host = (string) config('tenancy.central_domains.0');
        $this->get("http://{$host}/blog/preview/{$article->id}")
            ->assertOk()
            ->assertSee('Draf Berizin');
    }

    public function test_admin_platform_dapat_membuka_pengaturan_role_untuk_mengelola_izin_blog(): void
    {
        Permission::findOrCreate('manage_roles', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $admin = $this->centralUser('blog-role-admin@platform.test', ['manage_roles']);

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->assertTrue($admin->canAccessPanel(app('filament')->getPanel('admin')));
        $this->actingAs($admin)->get('/platform/roles')
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/Roles')
                ->where('actions.create', url('/platform/roles/create'))
                ->has('roles'));

        $editorRole = Role::create(['name' => 'blog_editor', 'guard_name' => 'web']);
        $editorRole->syncPermissions([CentralBlogAccess::WRITE, CentralBlogAccess::PREVIEW]);
        $editor = $this->centralUser('blog-role-editor@platform.test');
        $editor->assignRole($editorRole);

        $this->actingAs($editor);
        $this->assertTrue(CentralArticleResource::canCreate());
        $this->assertTrue(CentralBlogAccess::can($editor, CentralBlogAccess::PREVIEW));
        $this->assertFalse(CentralBlogAccess::can($editor, CentralBlogAccess::PUBLISH));
        $this->assertFalse(PlatformMediaStorageSettings::canAccess());
    }

    /** @param list<string> $permissions */
    private function centralUser(string $email, array $permissions = []): User
    {
        $user = User::withoutGlobalScopes()->create([
            'name' => $email,
            'email' => $email,
            'password' => 'kata-sandi-uji',
            'tenant_id' => null,
        ]);

        if ($permissions !== []) {
            $user->givePermissionTo($permissions);
        }

        return $user;
    }
}
