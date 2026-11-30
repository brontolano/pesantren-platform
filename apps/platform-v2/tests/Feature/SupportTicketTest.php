<?php

namespace Tests\Feature;

use App\Models\ModuleCatalogItem;
use App\Models\Organization;
use App\Models\PlatformOperator;
use App\Models\SupportTicket;
use App\Models\TenantAdmin;
use App\Models\TenantDomain;
use App\Services\Provisioning\TenantDatabaseProvisioner;
use App\Services\Support\SupportAttachmentScanner;
use App\Services\Tenancy\TenantConnection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FakeTenantDatabaseProvisioner;
use Tests\TestCase;

class SupportTicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_can_create_a_ticket_and_files_are_saved_outside_public_storage(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->app->instance(SupportAttachmentScanner::class, new class implements SupportAttachmentScanner
        {
            public function assertClean(UploadedFile $file): void {}
        });
        $organization = $this->readyOrganization('ticket-one.test', 'Pondok Tiket Satu');
        $this->createTenantAdmin($organization, 'admin@ticket-one.test');
        $this->tenantLogin($organization, 'admin@ticket-one.test');

        $response = $this->post('http://'.$organization->canonical_domain.'/pondok/dukungan', [
            'category' => 'website',
            'subject' => 'Halaman profil belum tersimpan',
            'impact' => 'sedang',
            'body' => 'Saat disimpan, halaman kembali ke formulir.',
            'attachments' => [UploadedFile::fake()->image('screenshot.png')],
        ]);

        $ticket = SupportTicket::query()->firstOrFail();
        $response->assertRedirect(route('tenant.support-tickets.show', $ticket));
        $this->assertSame('open', $ticket->status);
        $this->assertDatabaseHas('support_ticket_messages', ['support_ticket_id' => $ticket->id, 'is_internal' => false], 'central');
        $this->assertDatabaseHas('audit_events', ['event' => 'support.ticket_created', 'organization_id' => $organization->id], 'central');
        $attachment = $ticket->messages()->firstOrFail()->attachments()->firstOrFail();
        Storage::disk('local')->assertExists($attachment->storage_path);
        Storage::disk('public')->assertMissing($attachment->storage_path);
        $this->assertStringStartsWith('support-tickets/'.$ticket->id.'/', $attachment->storage_path);
        $this->get('http://'.$organization->canonical_domain.'/pondok/dukungan/'.$ticket->id.'/lampiran/'.$attachment->id)->assertOk();
        $this->post('http://'.$organization->canonical_domain.'/pondok/dukungan/'.$ticket->id.'/balas', ['body' => 'Tiket ini masih berlangsung.'])
            ->assertRedirect();
        $this->assertSame('waiting_on_platform', $ticket->fresh()->status);
    }

    public function test_attachment_upload_fails_closed_without_a_configured_scanner(): void
    {
        Storage::fake('local');
        config(['support.attachments.clamav.host' => null]);
        $organization = $this->readyOrganization('ticket-no-scanner.test', 'Pondok Tanpa Pemindai');
        $this->createTenantAdmin($organization, 'admin@ticket-no-scanner.test');
        $this->tenantLogin($organization, 'admin@ticket-no-scanner.test');

        $this->post('http://'.$organization->canonical_domain.'/pondok/dukungan', [
            'category' => 'website',
            'subject' => 'Lampiran harus diperiksa',
            'impact' => 'sedang',
            'body' => 'Berkas hanya boleh tersimpan setelah pemindai tersedia.',
            'attachments' => [UploadedFile::fake()->image('bukti.png')],
        ])->assertStatus(503);

        $this->assertDatabaseCount('support_tickets', 0, 'central');
        $this->assertSame([], Storage::disk('local')->allFiles('support-tickets'));
    }

    public function test_infected_attachment_is_rejected_before_ticket_or_file_is_created(): void
    {
        Storage::fake('local');
        $this->app->instance(SupportAttachmentScanner::class, new class implements SupportAttachmentScanner
        {
            public function assertClean(UploadedFile $file): void
            {
                abort(422, 'Lampiran ditolak karena terdeteksi berbahaya.');
            }
        });
        $organization = $this->readyOrganization('ticket-infected.test', 'Pondok Uji Lampiran');
        $this->createTenantAdmin($organization, 'admin@ticket-infected.test');
        $this->tenantLogin($organization, 'admin@ticket-infected.test');

        $this->post('http://'.$organization->canonical_domain.'/pondok/dukungan', [
            'category' => 'website',
            'subject' => 'Berkas uji berbahaya',
            'impact' => 'sedang',
            'body' => 'Permintaan ini harus ditolak.',
            'attachments' => [UploadedFile::fake()->image('bukti.png')],
        ])->assertStatus(422);

        $this->assertDatabaseCount('support_tickets', 0, 'central');
        $this->assertSame([], Storage::disk('local')->allFiles('support-tickets'));
    }

    public function test_reply_attachment_fails_closed_when_scanner_is_unavailable(): void
    {
        Storage::fake('local');
        config(['support.attachments.clamav.host' => null]);
        $organization = $this->readyOrganization('ticket-reply-scan.test', 'Pondok Balasan Tanpa Pemindai');
        $this->createTenantAdmin($organization, 'admin@ticket-reply-scan.test');
        $this->tenantLogin($organization, 'admin@ticket-reply-scan.test');
        $this->post('http://'.$organization->canonical_domain.'/pondok/dukungan', [
            'category' => 'website',
            'subject' => 'Tiket tanpa lampiran awal',
            'impact' => 'rendah',
            'body' => 'Tiket ini dibuat tanpa lampiran.',
        ])->assertRedirect();
        $ticket = SupportTicket::query()->firstOrFail();

        $this->post('http://'.$organization->canonical_domain.'/pondok/dukungan/'.$ticket->getKey().'/balas', [
            'body' => 'Pemindai sedang tidak tersedia.',
            'attachments' => [UploadedFile::fake()->image('balasan.png')],
        ])->assertStatus(503);

        $this->assertDatabaseCount('support_ticket_messages', 1, 'central');
        $this->assertDatabaseCount('support_ticket_attachments', 0, 'central');
        $this->assertSame([], Storage::disk('local')->allFiles('support-tickets'));
    }

    public function test_tenant_can_review_module_readiness_and_open_prefilled_request(): void
    {
        $operator = PlatformOperator::query()->create([
            'name' => 'Pemilik Platform',
            'email' => 'module-catalog-owner@example.test',
            'password' => 'test-password',
            'role' => 'owner',
            'is_active' => true,
        ]);
        $availableModule = ModuleCatalogItem::query()->create([
            'key' => 'directory',
            'name' => 'Direktori lembaga',
            'description' => 'Informasi lembaga untuk pengelola.',
            'primary_users' => 'Admin lembaga',
            'prerequisites' => ['Tenant harus selesai disiapkan.'],
            'available' => true,
            'implemented' => true,
        ]);
        $unavailableModule = ModuleCatalogItem::query()->create([
            'key' => 'ppdb',
            'name' => 'Penerimaan santri baru',
            'description' => 'Fitur rencana untuk penerimaan santri.',
            'primary_users' => 'Panitia penerimaan',
            'prerequisites' => ['Persyaratan belum ditetapkan.'],
            'available' => false,
            'implemented' => false,
        ]);

        $this->actingAs($operator, 'platform')
            ->get(route('platform.modules'))
            ->assertOk()
            ->assertSee('Admin lembaga')
            ->assertSee('Tenant harus selesai disiapkan.')
            ->assertSee('Belum didukung');

        $organization = $this->readyOrganization('module-review.test', 'Pondok Katalog Modul');
        $this->createTenantAdmin($organization, 'admin@module-review.test');
        $this->tenantLogin($organization, 'admin@module-review.test');

        $catalog = $this->get('http://'.$organization->canonical_domain.'/pondok/modul')
            ->assertOk()
            ->assertSee('Katalog modul')
            ->assertSee('Direktori lembaga')
            ->assertSee('Perlu aktivasi')
            ->assertSee('Ajukan aktivasi')
            ->assertSee('Penerimaan santri baru')
            ->assertSee('Tanyakan kesiapan modul');
        $catalog->assertSee(route('tenant.support-tickets.index', ['module' => $availableModule->key]), false);

        $this->get('http://'.$organization->canonical_domain.'/pondok/dukungan?module='.$availableModule->key)
            ->assertOk()
            ->assertSee('Permintaan aktivasi modul: Direktori lembaga')
            ->assertSee('Mohon tinjau aktivasi modul Direktori lembaga');

        $this->post('http://'.$organization->canonical_domain.'/pondok/dukungan', [
            'category' => 'modul',
            'subject' => 'Permintaan aktivasi modul: Direktori lembaga',
            'impact' => 'rendah',
            'body' => 'Mohon tinjau aktivasi modul Direktori lembaga untuk organisasi kami.',
        ])->assertRedirect();

        $this->assertDatabaseHas('support_tickets', [
            'organization_id' => $organization->id,
            'category' => 'modul',
            'subject' => 'Permintaan aktivasi modul: Direktori lembaga',
        ], 'central');

        $this->actingAs($operator, 'platform')
            ->get(rtrim((string) config('app.url', 'http://localhost'), '/').route('platform.organizations.modules', $organization, false))
            ->assertOk()
            ->assertSee('Pengguna utama:')
            ->assertSee('Modul belum memiliki implementasi.');

        $this->assertSame('ppdb', $unavailableModule->fresh()->key);
    }

    public function test_tenant_cannot_open_another_organizations_ticket_or_attachment(): void
    {
        $first = $this->readyOrganization('ticket-first.test', 'Pondok Tiket Pertama');
        $second = $this->readyOrganization('ticket-second.test', 'Pondok Tiket Kedua');
        $this->createTenantAdmin($first, 'admin@ticket-first.test');
        $this->createTenantAdmin($second, 'admin@ticket-second.test');
        $ticket = SupportTicket::query()->create([
            'organization_id' => $second->id,
            'ticket_code' => 'SUP-'.now()->format('ymd').'-'.strtoupper('SECOND99'),
            'category' => 'akun', 'subject' => 'Kendala kedua', 'impact' => 'rendah', 'priority' => 'normal', 'status' => 'open',
        ]);
        $message = $ticket->messages()->create(['actor_type' => 'tenant_admin', 'actor_id' => 1, 'body' => 'Isi tiket kedua', 'is_internal' => false]);
        $attachment = $message->attachments()->create(['original_name' => 'bukti.png', 'storage_path' => 'support-tickets/private.png', 'mime_type' => 'image/png', 'size_bytes' => 100]);

        $this->tenantLogin($first, 'admin@ticket-first.test');
        $this->get('http://'.$first->canonical_domain.'/pondok/dukungan/'.$ticket->id)->assertNotFound();
        $this->get('http://'.$first->canonical_domain.'/pondok/dukungan/'.$ticket->id.'/lampiran/'.$attachment->id)->assertNotFound();
    }

    public function test_internal_notes_never_appear_in_tenant_view_and_tenant_cannot_download_them(): void
    {
        Storage::fake('local');
        $organization = $this->readyOrganization('ticket-private.test', 'Pondok Catatan Privat');
        $this->createTenantAdmin($organization, 'admin@ticket-private.test');
        $ticket = SupportTicket::query()->create([
            'organization_id' => $organization->id,
            'ticket_code' => 'SUP-'.now()->format('ymd').'-'.strtoupper('PRIVATE9'),
            'category' => 'akun', 'subject' => 'Perlu pemeriksaan', 'impact' => 'rendah', 'priority' => 'normal', 'status' => 'open',
        ]);
        $public = $ticket->messages()->create(['actor_type' => 'platform_operator', 'actor_id' => 1, 'body' => 'Kami sedang membantu.', 'is_internal' => false]);
        $internal = $ticket->messages()->create(['actor_type' => 'platform_operator', 'actor_id' => 1, 'body' => 'CATATAN RAHASIA UJI', 'is_internal' => true]);
        $path = 'support-tickets/'.$ticket->id.'/private.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 test');
        $attachment = $internal->attachments()->create(['original_name' => 'catatan.pdf', 'storage_path' => $path, 'mime_type' => 'application/pdf', 'size_bytes' => 15]);

        $this->tenantLogin($organization, 'admin@ticket-private.test');
        $this->get('http://'.$organization->canonical_domain.'/pondok/dukungan/'.$ticket->id)
            ->assertOk()->assertSee('Kami sedang membantu.')->assertDontSee('CATATAN RAHASIA UJI');
        $this->get('http://'.$organization->canonical_domain.'/pondok/dukungan/'.$ticket->id.'/lampiran/'.$attachment->id)->assertNotFound();
    }

    public function test_platform_support_operator_can_manage_ticket_and_add_internal_note(): void
    {
        $organization = $this->readyOrganization('ticket-platform.test', 'Pondok Antrean Platform');
        $ticket = SupportTicket::query()->create([
            'organization_id' => $organization->id,
            'ticket_code' => 'SUP-'.now()->format('ymd').'-'.strtoupper('MANAGE99'),
            'category' => 'website', 'subject' => 'Domain perlu dicek', 'impact' => 'tinggi', 'priority' => 'high', 'status' => 'open',
        ]);
        $operator = PlatformOperator::query()->create(['name' => 'Petugas Dukungan', 'email' => 'support-ticket@example.test', 'password' => 'test-password', 'role' => 'support', 'is_active' => true]);

        $this->actingAs($operator, 'platform')->withSession(['platform_access_version' => $operator->access_version])
            ->get(route('platform.support.tickets.show', $ticket))->assertOk()->assertSee('Domain perlu dicek');
        $this->actingAs($operator, 'platform')->withSession(['platform_access_version' => $operator->access_version])
            ->post(route('platform.support.tickets.reply', $ticket), ['body' => 'Catatan internal operator', 'is_internal' => '1'])
            ->assertRedirect();
        $this->assertDatabaseHas('support_ticket_messages', ['support_ticket_id' => $ticket->id, 'body' => 'Catatan internal operator', 'is_internal' => true], 'central');
        $this->actingAs($operator, 'platform')->withSession(['platform_access_version' => $operator->access_version])
            ->post(route('platform.support.tickets.reply', $ticket), ['body' => 'Balasan untuk pesantren'])
            ->assertRedirect();
        $this->assertDatabaseHas('support_ticket_messages', ['support_ticket_id' => $ticket->id, 'body' => 'Balasan untuk pesantren', 'is_internal' => false], 'central');
        $this->assertSame('waiting_on_tenant', $ticket->fresh()->status);
        $this->actingAs($operator, 'platform')->withSession(['platform_access_version' => $operator->access_version])
            ->patch(route('platform.support.tickets.update', $ticket), ['status' => 'in_progress', 'priority' => 'urgent', 'assigned_operator_id' => $operator->id])
            ->assertRedirect();
        $ticket->refresh();
        $this->assertSame('in_progress', $ticket->status);
        $this->assertSame('urgent', $ticket->priority);
        $this->assertSame($operator->id, $ticket->assigned_operator_id);
        $this->assertDatabaseHas('audit_events', ['event' => 'support.ticket_updated', 'organization_id' => $organization->id], 'central');
    }

    public function test_platform_roles_without_ticket_permission_cannot_open_support_queue(): void
    {
        $operator = PlatformOperator::query()->create(['name' => 'Operator Produk', 'email' => 'product-ticket@example.test', 'password' => 'test-password', 'role' => 'product', 'is_active' => true]);
        $this->actingAs($operator, 'platform')->withSession(['platform_access_version' => $operator->access_version])
            ->get(route('platform.support.tickets.index'))->assertForbidden();
    }

    private function readyOrganization(string $domain, string $name): Organization
    {
        $organization = Organization::query()->create([
            'name' => $name, 'slug' => str_replace('.', '-', $domain), 'organization_type' => 'pesantren',
            'canonical_domain' => $domain, 'first_admin_email' => 'admin@'.$domain, 'setup_state' => 'ready', 'service_state' => 'active',
        ]);
        TenantDomain::query()->create(['organization_id' => $organization->id, 'domain' => $domain, 'is_canonical' => true, 'verified_at' => now()]);
        $this->app->instance(TenantDatabaseProvisioner::class, new FakeTenantDatabaseProvisioner);
        app(TenantDatabaseProvisioner::class)->provision($organization);

        return $organization->fresh();
    }

    private function createTenantAdmin(Organization $organization, string $email): void
    {
        $this->get('http://'.$organization->canonical_domain.'/pondok/login')->assertOk();
        $connection = app(TenantConnection::class);
        $connection->forOrganization($organization);
        try {
            TenantAdmin::query()->create(['name' => 'Admin Tiket', 'email' => $email, 'password' => 'password-test-1234', 'is_active' => true]);
        } finally {
            $connection->clear();
        }
    }

    private function tenantLogin(Organization $organization, string $email): void
    {
        $this->post('http://'.$organization->canonical_domain.'/pondok/login', ['email' => $email, 'password' => 'password-test-1234'])
            ->assertRedirect('/pondok/beranda');
    }
}
