<?php

namespace Tests\Feature;

use App\Models\PlatformDomainHealth;
use App\Models\PlatformAnnouncement;
use App\Models\PlatformIncident;
use App\Models\PlatformSupportTicket;
use App\Models\Tenant;
use App\Services\PlatformDomainMonitoringService;
use App\Services\PlatformDomainProbe;
use App\Services\PlatformIncidentService;
use App\Http\Middleware\RedirectDomainFallback;
use App\Http\Middleware\RedirectDomainKanonis;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Stancl\Tenancy\Database\Models\Domain;
use Tests\Concerns\InteractsWithPpdbTestDatabase;
use Tests\TestCase;

class PlatformDomainMonitoringTest extends TestCase
{
    use InteractsWithPpdbTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensurePpdbTestingSchemaReady([
            'users', 'tenants', 'domains', 'roles', 'permissions', 'model_has_roles',
            'platform_support_tickets', 'platform_support_ticket_status_changes', 'platform_support_replies', 'platform_incidents',
            'platform_domain_health_checks', 'platform_announcements', 'platform_announcement_reads',
        ]);
        $this->truncatePpdbTables([
            'platform_support_ticket_status_changes', 'platform_support_replies', 'platform_support_tickets', 'platform_incidents',
            'platform_announcement_reads', 'platform_announcements', 'platform_domain_health_checks',
            'model_has_roles', 'domains', 'tenants', 'users', 'roles', 'permissions',
        ]);
        Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    }

    public function test_domain_tidak_akses_menjadi_monitoring_lalu_membuka_satu_tiket_setelah_24_jam(): void
    {
        $tenant = $this->tenantWithDomain('domain-monitoring', 'monitor.example.test');
        $probe = new class extends PlatformDomainProbe {
            public function probe(string $domain): array
            {
                return [
                    'domain' => $domain, 'dns_ok' => true, 'dns_addresses' => ['192.0.2.10'],
                    'dns_expected_addresses' => [], 'https_ok' => true, 'https_expires_at' => now()->addMonth(),
                    'accessible' => false, 'http_status' => null, 'response_ms' => null,
                    'error' => 'timeout', 'checked_at' => now()->toIso8601String(),
                ];
            }
        };
        app()->instance(PlatformDomainProbe::class, $probe);
        $service = app(PlatformDomainMonitoringService::class);

        $first = $service->checkAll();
        $this->assertSame(1, $first['checked']);
        $this->assertDatabaseHas('platform_domain_health_checks', ['status' => 'monitoring']);
        $this->assertDatabaseCount('platform_incidents', 0);

        PlatformDomainHealth::query()->update(['first_failure_at' => Carbon::now()->subHours(25)]);
        $service->checkAll();

        $this->assertDatabaseHas('platform_domain_health_checks', ['status' => 'unavailable', 'active_issue_key' => 'website-unavailable']);
        $this->assertDatabaseCount('platform_incidents', 1);
        $this->assertDatabaseCount('platform_support_tickets', 1);
        $this->assertDatabaseHas('platform_incidents', [
            'incident_key' => 'website-unavailable',
            'platform_announcement_id' => PlatformAnnouncement::query()->value('id'),
        ]);
    }

    public function test_respons_lambat_membuka_insiden_setelah_tiga_probe_dan_pulih_setelah_dua_normal(): void
    {
        $tenant = $this->tenantWithDomain('domain-slow', 'slow.example.test');
        $slow = new class extends PlatformDomainProbe {
            public bool $isSlow = true;

            public function probe(string $domain): array
            {
                return [
                    'domain' => $domain, 'dns_ok' => true, 'dns_addresses' => ['192.0.2.10'],
                    'dns_expected_addresses' => [], 'https_ok' => true, 'https_expires_at' => now()->addMonth(),
                    'accessible' => true, 'http_status' => 200, 'response_ms' => $this->isSlow ? 3501 : 120,
                    'error' => null, 'checked_at' => now()->toIso8601String(),
                ];
            }
        };
        app()->instance(PlatformDomainProbe::class, $slow);
        $service = app(PlatformDomainMonitoringService::class);

        $service->checkAll();
        $service->checkAll();
        $service->checkAll();
        $this->assertDatabaseHas('platform_domain_health_checks', ['status' => 'slow']);
        $this->assertDatabaseCount('platform_incidents', 1);

        $slow->isSlow = false;
        $service->checkAll();
        $service->checkAll();
        $this->assertDatabaseHas('platform_domain_health_checks', ['status' => 'normal']);
        $this->assertDatabaseHas('platform_incidents', ['status' => 'recovered']);
        $this->assertDatabaseHas('platform_support_tickets', ['status' => 'closed']);
        $this->assertDatabaseHas('platform_support_ticket_status_changes', [
            'event_type' => 'transition',
            'from_status' => 'open',
            'to_status' => 'closed',
            'actor_user_id' => null,
            'actor_name' => 'Otomatisasi',
        ]);
    }

    public function test_dns_salah_langsung_membuka_tiket_otomatis_tanpa_actor(): void
    {
        $tenant = $this->tenantWithDomain('domain-dns', 'dns.example.test');
        app()->instance(PlatformDomainProbe::class, new class extends PlatformDomainProbe {
            public function probe(string $domain): array
            {
                return [
                    'domain' => $domain, 'dns_ok' => false, 'dns_addresses' => ['198.51.100.5'],
                    'dns_expected_addresses' => ['192.0.2.10'], 'https_ok' => true, 'https_expires_at' => now()->addMonth(),
                    'accessible' => false, 'http_status' => null, 'response_ms' => null,
                    'error' => 'dns_mismatch', 'checked_at' => now()->toIso8601String(),
                ];
            }
        });

        app(PlatformDomainMonitoringService::class)->checkAll();

        $this->assertDatabaseHas('platform_incidents', ['component' => 'dns', 'incident_key' => 'dns-mismatch']);
        $this->assertDatabaseHas('platform_support_tickets', ['created_by_user_id' => null, 'category' => 'website']);
    }

    public function test_https_mengirim_pengumuman_h30_lalu_h7_secara_idempoten(): void
    {
        $tenant = $this->tenantWithDomain('domain-expiry', 'expiry.example.test');
        $probe = new class extends PlatformDomainProbe {
            public Carbon $expiresAt;

            public function __construct()
            {
                $this->expiresAt = now()->addDays(30);
            }

            public function probe(string $domain): array
            {
                return [
                    'domain' => $domain, 'dns_ok' => true, 'dns_addresses' => ['192.0.2.10'],
                    'dns_expected_addresses' => [], 'https_ok' => true, 'https_expires_at' => $this->expiresAt,
                    'accessible' => true, 'http_status' => 200, 'response_ms' => 120,
                    'error' => null, 'checked_at' => now()->toIso8601String(),
                ];
            }
        };
        app()->instance(PlatformDomainProbe::class, $probe);
        $service = app(PlatformDomainMonitoringService::class);

        $service->checkAll();
        $service->checkAll();
        $this->assertDatabaseCount('platform_announcements', 1);
        $this->assertDatabaseHas('platform_domain_health_checks', ['https_warning_stage' => 30]);

        $probe->expiresAt = now()->addDays(6);
        $service->checkAll();
        $this->assertDatabaseCount('platform_announcements', 2);
        $this->assertDatabaseHas('platform_announcements', ['title' => 'HTTPS expiry.example.test perlu diperpanjang (H-7)']);
        $this->assertDatabaseHas('platform_domain_health_checks', ['https_warning_stage' => 7]);

        $probe->expiresAt = now()->addHours(20);
        $service->checkAll();
        $this->assertDatabaseCount('platform_announcements', 3);
        $this->assertDatabaseHas('platform_announcements', ['title' => 'HTTPS expiry.example.test perlu diperpanjang (H-1)']);
        $this->assertDatabaseHas('platform_domain_health_checks', ['https_warning_stage' => 1]);
    }

    public function test_fallback_subdomain_aktif_setelah_24_jam_dan_kembali_ke_domain_utama_setelah_dua_probe(): void
    {
        $tenant = $this->tenantWithDomain('domain-fallback', 'custom-fallback.example.test');
        $tenant->domains()->create([
            'domain' => 'fallback.example.test',
            'type' => 'subdomain',
            'is_primary' => false,
        ]);
        $tenant = $tenant->fresh(['domains']);

        $probe = new class extends PlatformDomainProbe {
            public bool $primaryHealthy = false;

            public function probe(string $domain): array
            {
                $isPrimary = $domain === 'custom-fallback.example.test';
                $healthy = ! $isPrimary || $this->primaryHealthy;

                return [
                    'domain' => $domain, 'dns_ok' => true, 'dns_addresses' => ['192.0.2.10'],
                    'dns_expected_addresses' => [], 'https_ok' => true, 'https_expires_at' => now()->addMonth(),
                    'accessible' => $healthy, 'http_status' => $healthy ? 200 : null,
                    'response_ms' => $healthy ? 120 : null,
                    'error' => $healthy ? null : 'timeout', 'checked_at' => now()->toIso8601String(),
                ];
            }
        };
        app()->instance(PlatformDomainProbe::class, $probe);
        $service = app(PlatformDomainMonitoringService::class);

        $service->checkAll();
        PlatformDomainHealth::query()
            ->where('domain', 'custom-fallback.example.test')
            ->update(['first_failure_at' => Carbon::now()->subHours(25)]);
        $service->checkAll();

        $this->assertDatabaseHas('platform_domain_health_checks', [
            'domain' => 'custom-fallback.example.test',
            'fallback_active' => true,
            'fallback_domain' => 'fallback.example.test',
        ]);
        $this->assertDatabaseHas('platform_domain_health_checks', [
            'domain' => 'fallback.example.test',
            'status' => 'normal',
        ]);

        $request = Request::create('https://custom-fallback.example.test/beranda?mode=public', 'GET');
        $response = app(RedirectDomainFallback::class)->handle($request, fn () => response('next'));
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(
            'https://fallback.example.test/beranda?mode=public',
            $response->headers->get('Location'),
        );

        $tenant->domains()->where('domain', 'custom-fallback.example.test')->update(['is_canonical' => true]);
        $fallbackRequest = Request::create('https://fallback.example.test/beranda', 'GET');
        $canonicalResponse = app(RedirectDomainKanonis::class)->handle($fallbackRequest, fn () => response('next'));
        $this->assertSame(200, $canonicalResponse->getStatusCode());

        $probe->primaryHealthy = true;
        $service->checkAll();
        $service->checkAll();
        $this->assertDatabaseHas('platform_domain_health_checks', [
            'domain' => 'custom-fallback.example.test',
            'fallback_active' => false,
        ]);

        $restored = Request::create('https://custom-fallback.example.test/beranda', 'GET');
        $restoredResponse = app(RedirectDomainFallback::class)->handle($restored, fn () => response('next'));
        $this->assertSame(200, $restoredResponse->getStatusCode());
    }

    private function tenantWithDomain(string $id, string $domain): Tenant
    {
        $tenant = Tenant::withoutEvents(fn () => Tenant::create([
            'id' => $id,
            'name' => 'Pesantren '.ucfirst($id),
            'is_active' => true,
            'status' => 'active',
        ]));
        $tenant->domains()->create(['domain' => $domain, 'type' => 'website', 'is_primary' => true]);

        return $tenant->fresh(['domains']);
    }
}
