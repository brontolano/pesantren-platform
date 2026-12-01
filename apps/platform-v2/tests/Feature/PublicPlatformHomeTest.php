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
            ->assertSee('Teknologi yang membantu pesantren')
            ->assertSee(route('tenant-access.create'), false)
            ->assertSee(route('platform.login'), false)
            ->assertSee('Kontribusi bersifat sukarela dan tidak menentukan akses layanan.');

        $this->get(route('platform.login'))->assertOk()->assertSee('Akses operator');
        $this->get(route('tenant-access.create'))->assertOk();
    }
}
