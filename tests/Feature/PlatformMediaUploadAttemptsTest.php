<?php

namespace Tests\Feature;

use App\Models\CentralMediaUploadAttempt;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformMediaUploadAttemptsTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'central_media_files', 'central_media_upload_attempts',
            'roles', 'permissions', 'model_has_roles',
        ]);
        $this->truncatePpdbTables([
            'central_media_upload_attempts', 'central_media_files', 'model_has_roles', 'domains', 'tenants', 'users', 'roles', 'permissions',
        ]);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        Storage::fake('platform-private');
        Config::set(['central_media.scanner.driver' => 'disabled', 'central_media.metadata.driver' => 'disabled']);
    }

    public function test_riwayat_upload_gagal_memakai_surface_theme_satu(): void
    {
        $admin = $this->user('attempts-admin@example.test');
        $admin->assignRole('super_admin');
        CentralMediaUploadAttempt::query()->create([
            'token' => (string) Str::uuid(),
            'disk' => 'platform-private',
            'path' => 'blog/media/failure.png',
            'original_name' => 'failure.png',
            'status' => CentralMediaUploadAttempt::STATUS_FAILED,
            'attempts' => 1,
            'failure_reason' => 'Pemeriksaan metadata belum selesai.',
            'uploaded_by_user_id' => $admin->id,
            'expires_at' => now()->addHour(),
        ]);

        $this->actingAs($admin)->get('/platform/central-media-upload-attempts')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/MediaUploadAttempts')
                ->where('summary.all', 1)
                ->where('summary.retryable', 1)
                ->where('attempts.data.0.name', 'failure.png')
                ->where('attempts.data.0.can_retry', true));
    }

    public function test_retry_upload_gagal_mendaftarkan_media_dan_menghapus_status_gagal(): void
    {
        $admin = $this->user('attempts-retry@example.test');
        $admin->assignRole('super_admin');
        $path = UploadedFile::fake()->image('retry.png', 320, 180)->storeAs('blog/media', 'retry.png', 'platform-private');
        $attempt = CentralMediaUploadAttempt::query()->create([
            'token' => (string) Str::uuid(),
            'disk' => 'platform-private',
            'path' => $path,
            'original_name' => 'retry.png',
            'status' => CentralMediaUploadAttempt::STATUS_FAILED,
            'attempts' => 1,
            'failure_reason' => 'Kegagalan sementara.',
            'uploaded_by_user_id' => $admin->id,
            'expires_at' => now()->addHour(),
        ]);

        $this->from('/platform/central-media-upload-attempts')
            ->withTestingCsrfToken()
            ->actingAs($admin)
            ->post('/platform/central-media-upload-attempts/'.$attempt->id.'/retry')
            ->assertRedirect('/platform/central-media-upload-attempts');

        $this->assertDatabaseHas('central_media_upload_attempts', [
            'id' => $attempt->id,
            'status' => CentralMediaUploadAttempt::STATUS_REGISTERED,
        ]);
    }

    public function test_akun_tenant_tidak_dapat_membuka_riwayat_upload_pusat(): void
    {
        $tenantId = 'attempts-boundary-'.bin2hex(random_bytes(3));
        DB::table('tenants')->insert(['id' => $tenantId, 'name' => 'Tenant Media', 'is_active' => true, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $tenantUser = $this->user('attempts-tenant@example.test', $tenantId);

        $this->actingAs($tenantUser)->get('/platform/central-media-upload-attempts')->assertForbidden();
    }

    private function user(string $email, ?string $tenantId = null): User
    {
        return User::withoutGlobalScopes()->forceCreate(['tenant_id' => $tenantId, 'name' => 'Pengguna Media', 'email' => $email, 'password' => 'kata-sandi-uji']);
    }
}
