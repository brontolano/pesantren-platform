<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPlatformHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_root_is_a_public_landing_with_separate_client_and_team_login_paths(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Dari majelis ilmu, menuju')
            ->assertSee('masa depan pesantren.')
            ->assertSee(route('tenant-access.create'), false)
            ->assertSee(route('platform.login'), false)
            ->assertSee('Mulai perjalanan')
            ->assertSee('Bagikan kisah pengelola')
            ->assertSee('LEMBAR PERTAMA MENANTI SUARA PESANTREN ANDA')
            ->assertSee('Jangan sertakan data pribadi santri.')
            ->assertSee('Ilustrasi AI')
            ->assertSee('admin@pesantren.online')
            ->assertSee('Kontribusi tidak wajib dan tidak menentukan akses layanan.');

        $this->get(route('platform.login'))->assertOk()->assertSee('Akses operator');
        $this->get(route('tenant-access.create'))->assertOk();
    }
}
