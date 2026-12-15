<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PermissionAccessTest extends TestCase
{
    use DatabaseTransactions;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        // Resource ini hanya menguji izin pusat. Gunakan koneksi central agar
        // fixture tidak perlu membuat database tenant fisik di dalam transaksi.
        config([
            'tenancy.bootstrappers' => array_values(array_filter(
                config('tenancy.bootstrappers', []),
                static fn (string $bootstrapper): bool => $bootstrapper
                    !== \Stancl\Tenancy\Bootstrappers\DatabaseTenancyBootstrapper::class,
            )),
        ]);

        $this->seed(RolesAndPermissionsSeeder::class);

        // Permission test hanya memerlukan row tenant pusat. Jangan memicu
        // provision database fisik ketika DatabaseTransactions sedang aktif;
        // PostgreSQL menolak CREATE DATABASE di dalam transaksi.
        $this->tenant = Tenant::withoutEvents(fn () => Tenant::create([
            'id' => 'asy-syifaa', 'name' => 'Asy-Syifaa', 'is_active' => true,
        ]));
        $this->tenant->domains()->create(['domain' => 'asy-syifaa.localhost']);
    }

    public function test_user_without_manage_users_permission_is_redirected_from_user_resource_endpoint(): void
    {
        $user = User::withoutGlobalScopes()->create([
            'name' => 'Guru Asy-Syifaa',
            'email' => 'guru@asy-syifaa.localhost',
            'password' => 'password',
            'tenant_id' => 'asy-syifaa',
        ]);
        // Guru adalah staf panel yang valid, tetapi tidak memiliki
        // `manage_users`; ini menguji otorisasi resource, bukan gerbang
        // peserta/wali yang memang harus diarahkan keluar dari panel.
        $user->assignRole('guru');

        $response = $this
            ->withServerVariables(['HTTP_HOST' => 'asy-syifaa.localhost'])
            ->actingAs($user)
            ->get('http://asy-syifaa.localhost/admin/users');

        // Filament's resource authorization returns the authenticated user to
        // the panel home when canViewAny() is false. It must not render the
        // users table or permit the resource action.
        $response->assertRedirect('http://asy-syifaa.localhost/admin');
    }
}
