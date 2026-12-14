<?php

namespace Tests\Feature;

use Tests\TestCase;

class PlatformLogoutTest extends TestCase
{
    public function test_logout_hanya_menerima_post(): void
    {
        $this->get('/keluar')->assertMethodNotAllowed();
    }

    public function test_logout_dari_domain_pusat_kembali_ke_login_platform(): void
    {
        $this->withTestingCsrfToken()->post('/keluar')->assertRedirect('/platform/login');
    }
}
