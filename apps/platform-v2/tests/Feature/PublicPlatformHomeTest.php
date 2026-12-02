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
            ->assertSee('Setiap pesantren')
            ->assertSee('punya')
            ->assertSee('cerita.')
            ->assertSee(route('tenant-access.create'), false)
            ->assertSee(route('platform.login'), false)
            ->assertSee('Ikuti perjalanannya')
            ->assertSee('Kirim cerita Anda')
            ->assertSee('KISAH PERTAMA DITUNGGU')
            ->assertSee('admin@pesantren.online')
            ->assertSee('Kontribusi tidak wajib dan tidak menentukan akses layanan.');

        $this->get(route('platform.login'))->assertOk()->assertSee('Akses operator');
        $this->get(route('tenant-access.create'))->assertOk();
    }
}
