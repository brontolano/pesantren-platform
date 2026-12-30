<?php

namespace Tests\Feature;

use App\Models\CentralMediaSetting;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformMediaSettingsUiTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'central_media_settings', 'roles', 'permissions', 'model_has_roles', 'platform_operator_sessions',
        ]);
        $this->truncatePpdbTables(['central_media_settings', 'model_has_roles', 'tenants', 'users', 'roles', 'permissions', 'platform_operator_sessions']);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        Storage::fake('platform-private');
    }

    public function test_pengaturan_kuota_merender_shell_theme_1_dan_ringkasan_kapasitas(): void
    {
        $admin = $this->user('media-settings-admin@example.test', null, true);
        CentralMediaSetting::query()->create(['id' => 1, 'quota_gb' => 100, 'updated_by_user_id' => $admin->id]);

        $this->actingAs($admin)->get('/platform/central-media-settings')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/MediaSettings')
                ->where('setting.quota_gb', 100)
                ->where('setting.measurement_status', 'ready')
                ->where('setting.usage_percent', 0));
    }

    public function test_hanya_superadmin_pusat_dapat_mengubah_kuota(): void
    {
        $admin = $this->user('media-settings-save@example.test', null, true);
        CentralMediaSetting::query()->create(['id' => 1, 'quota_gb' => 100]);

        $this->from('/platform')->actingAs($admin)->withTestingCsrfToken()
            ->post('/platform/security/step-up/verify', ['current_password' => 'kata-sandi-uji'])
            ->assertRedirect('/platform');
        $this->withTestingCsrfToken()->actingAs($admin)->patch('/platform/central-media-settings', ['quota_gb' => 200])
            ->assertRedirect('/platform/central-media-settings')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('central_media_settings', ['id' => 1, 'quota_gb' => 200, 'updated_by_user_id' => $admin->id]);
    }

    public function test_operator_biasa_tidak_dapat_mengubah_kuota(): void
    {
        $editor = $this->user('media-settings-editor@example.test');
        CentralMediaSetting::query()->create(['id' => 1, 'quota_gb' => 100]);

        $this->withTestingCsrfToken()->actingAs($editor)
            ->patch('/platform/central-media-settings', ['quota_gb' => 200])
            ->assertForbidden();
    }

    public function test_kuota_menolak_nilai_tidak_valid_dan_tidak_mengubah_setting(): void
    {
        $admin = $this->user('media-settings-validation@example.test', null, true);
        CentralMediaSetting::query()->create(['id' => 1, 'quota_gb' => 100]);

        $this->from('/platform')->actingAs($admin)->withTestingCsrfToken()
            ->post('/platform/security/step-up/verify', ['current_password' => 'kata-sandi-uji'])
            ->assertRedirect('/platform');
        $this->withTestingCsrfToken()->actingAs($admin)->patch('/platform/central-media-settings', ['quota_gb' => 0])
            ->assertSessionHasErrors('quota_gb');

        $this->assertDatabaseHas('central_media_settings', ['id' => 1, 'quota_gb' => 100]);
    }

    private function user(string $email, ?string $tenantId = null, bool $superAdmin = false): User
    {
        $user = User::withoutGlobalScopes()->forceCreate([
            'tenant_id' => $tenantId,
            'name' => 'Pengguna Media Settings',
            'email' => $email,
            'password' => 'kata-sandi-uji',
        ]);

        if ($superAdmin) {
            $user->assignRole('super_admin');
        }

        return $user;
    }
}
