<?php

namespace Tests\Feature;

use App\Models\CentralMediaFile;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformMediaTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'central_media_files', 'central_article_media',
            'roles', 'permissions', 'model_has_roles',
        ]);
        $this->truncatePpdbTables(['central_article_media', 'central_media_files', 'model_has_roles', 'domains', 'tenants', 'users', 'roles', 'permissions']);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    }

    public function test_pustaka_media_menggunakan_shell_inertia_dan_filter_pusat(): void
    {
        $admin = $this->user('media-admin@example.test');
        $admin->assignRole('super_admin');
        $media = CentralMediaFile::query()->create([
            'key' => (string) Str::uuid(),
            'disk' => 'local',
            'path' => 'blog/media/sample.png',
            'original_name' => 'sample.png',
            'mime_type' => 'image/png',
            'size_bytes' => 2048,
            'visibility' => 'private',
            'status' => 'ready',
            'alt_text' => 'Contoh gambar',
        ]);

        $this->actingAs($admin)
            ->get('/platform/central-media-files?kind=image')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/Media')
                ->where('filters.kind', 'image')
                ->where('summary.all', 1)
                ->where('summary.ready', 1)
                ->where('media.data.0.id', $media->id)
                ->where('media.data.0.alt_text', 'Contoh gambar'));
    }

    public function test_editor_media_mengubah_alt_text_dengan_izin_write(): void
    {
        $admin = $this->user('media-editor@example.test');
        $admin->assignRole('super_admin');
        $media = CentralMediaFile::query()->create([
            'key' => (string) Str::uuid(), 'disk' => 'local', 'path' => 'blog/media/alt.png',
            'original_name' => 'alt.png', 'mime_type' => 'image/png', 'size_bytes' => 100,
            'visibility' => 'private', 'status' => 'ready', 'alt_text' => null,
        ]);

        $this->withTestingCsrfToken()->actingAs($admin)
            ->patch('/platform/central-media-files/'.$media->id, ['alt_text' => 'Alt baru'])
            ->assertRedirect();

        $this->assertDatabaseHas('central_media_files', ['id' => $media->id, 'alt_text' => 'Alt baru']);
    }

    public function test_akun_tenant_tidak_dapat_membuka_pustaka_media_pusat(): void
    {
        $tenantId = 'media-boundary-'.bin2hex(random_bytes(3));
        DB::table('tenants')->insert(['id' => $tenantId, 'name' => 'Tenant Media', 'is_active' => true, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $tenantUser = $this->user('tenant-media@example.test', $tenantId);

        $this->actingAs($tenantUser)->get('/platform/central-media-files')->assertForbidden();
    }

    private function user(string $email, ?string $tenantId = null): User
    {
        return User::withoutGlobalScopes()->forceCreate(['tenant_id' => $tenantId, 'name' => 'Pengguna Media', 'email' => $email, 'password' => 'kata-sandi-uji']);
    }
}
