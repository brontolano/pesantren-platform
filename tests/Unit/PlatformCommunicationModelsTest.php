<?php

namespace Tests\Unit;

use App\Filament\Resources\PlatformAnnouncements\PlatformAnnouncementResource;
use App\Models\PlatformAnnouncement;
use App\Models\PlatformAnnouncementRead;
use App\Models\PlatformSupportAttachment;
use App\Models\PlatformSupportReply;
use App\Models\PlatformSupportTicket;
use App\Models\Tenant;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PlatformCommunicationModelsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.connections.platform_test', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        Config::set('database.default', 'platform_test');
        Config::set('tenancy.database.central_connection', 'platform_test');
        DB::purge('platform_test');

        (require base_path('database/migrations/2026_11_27_000001_create_platform_announcements_table.php'))->up();
        (require base_path('database/migrations/2026_12_16_000002_add_public_visibility_to_platform_announcements_table.php'))->up();
        (require base_path('database/migrations/2026_11_27_000002_create_platform_support_tickets_table.php'))->up();
        (require base_path('database/migrations/2026_12_07_000003_create_platform_support_attachments_table.php'))->up();
        (require base_path('database/migrations/2026_12_07_000004_add_assignment_to_platform_support_tickets_table.php'))->up();
        (require base_path('database/migrations/2026_12_18_000001_create_platform_support_ticket_status_changes_table.php'))->up();
    }

    public function test_pengumuman_hanya_muncul_pada_tenant_dan_periode_yang_sesuai(): void
    {
        $this->announcement(['title' => 'Untuk semua']);
        $this->announcement(['title' => 'Khusus tenant A', 'target_scope' => 'tenant', 'tenant_id' => 'tenant-a']);
        $this->announcement(['title' => 'Tenant lain', 'target_scope' => 'tenant', 'tenant_id' => 'tenant-b']);
        $this->announcement(['title' => 'Masih draf', 'status' => 'draft']);
        $this->announcement(['title' => 'Belum tayang', 'published_at' => now()->addHour()]);
        $this->announcement(['title' => 'Sudah berakhir', 'ends_at' => now()->subSecond()]);

        $titles = PlatformAnnouncement::query()->visibleTo('tenant-a')->pluck('title')->all();

        $this->assertEqualsCanonicalizing(['Untuk semua', 'Khusus tenant A'], $titles);
    }

    public function test_ringkasan_pratinjau_membedakan_semua_pesantren_dan_tenant_terpilih(): void
    {
        $all = PlatformAnnouncement::make(['target_scope' => 'all']);
        $specific = PlatformAnnouncement::make(['target_scope' => 'tenant']);
        $specific->setRelation('tenant', (new Tenant)->forceFill(['name' => 'Pesantren Uji']));

        $this->assertSame('semua pesantren', PlatformAnnouncementResource::audienceLabel($all));
        $this->assertSame('Pesantren Uji', PlatformAnnouncementResource::audienceLabel($specific));
    }

    public function test_tiket_dan_balasan_internal_tersaring_oleh_scope_tenant(): void
    {
        $ticket = PlatformSupportTicket::query()->create([
            'ticket_number' => 'PO-TEST-000001',
            'tenant_id' => 'tenant-a',
            'created_by_user_id' => 1,
            'category' => 'teknis',
            'impact' => 'sebagian_terhambat',
            'priority' => 'normal',
            'subject' => 'Website belum tampil',
            'description' => 'Website pesantren belum dapat dibuka oleh pengunjung.',
            'status' => 'open',
        ]);
        PlatformSupportTicket::query()->create([
            'ticket_number' => 'PO-TEST-000002',
            'tenant_id' => 'tenant-b',
            'created_by_user_id' => 2,
            'category' => 'website',
            'impact' => 'pertanyaan',
            'priority' => 'normal',
            'subject' => 'Pertanyaan tenant lain',
            'description' => 'Detail bantuan untuk tenant lain.',
            'status' => 'open',
        ]);

        $ticket->replies()->createMany([
            ['author_user_id' => 10, 'author_name' => 'Tim bantuan', 'is_internal' => false, 'body' => 'Balasan untuk tenant.'],
            ['author_user_id' => 10, 'author_name' => 'Tim bantuan', 'is_internal' => true, 'body' => 'Catatan internal.'],
        ]);

        $tickets = PlatformSupportTicket::query()
            ->forTenant('tenant-a')
            ->with(['replies' => fn ($query) => $query->public()])
            ->get();

        $this->assertCount(1, $tickets);
        $this->assertSame('tenant-a', $tickets->first()->tenant_id);
        $this->assertSame(['Balasan untuk tenant.'], $tickets->first()->replies->pluck('body')->all());
        $this->assertSame(1, PlatformSupportReply::query()->public()->count());
    }

    public function test_pengumuman_mendesak_tetap_terlihat_dan_scope_tenant_tetap_berlaku(): void
    {
        $urgent = $this->announcement([
            'title' => 'Tindakan segera',
            'priority' => 'mendesak',
            'target_scope' => 'tenant',
            'tenant_id' => 'tenant-a',
        ]);

        $this->assertSame(['Tindakan segera'], PlatformAnnouncement::query()->visibleTo('tenant-a')->pluck('title')->all());
        $this->assertSame([], PlatformAnnouncement::query()->visibleTo('tenant-b')->pluck('title')->all());
        $this->assertNull(PlatformAnnouncementRead::query()->where('platform_announcement_id', $urgent->getKey())->first());
    }

    public function test_status_publik_hanya_memilih_pengumuman_yang_disetujui_dan_berlaku(): void
    {
        $this->announcement(['title' => 'Status publik', 'public_visible' => true]);
        $this->announcement(['title' => 'Masih internal', 'public_visible' => false]);
        $this->announcement(['title' => 'Khusus tenant', 'public_visible' => true, 'target_scope' => 'tenant', 'tenant_id' => 'tenant-a']);
        $this->announcement(['title' => 'Dijadwalkan', 'public_visible' => true, 'published_at' => now()->addHour()]);
        $this->announcement(['title' => 'Draf publik', 'public_visible' => true, 'status' => 'draft']);

        $this->assertSame(['Status publik'], PlatformAnnouncement::query()->publicStatus()->pluck('title')->all());
    }

    public function test_lampiran_kasus_menyimpan_tenant_dan_tiketnya(): void
    {
        $ticket = PlatformSupportTicket::query()->create([
            'ticket_number' => 'PO-TEST-ATTACH-001',
            'tenant_id' => 'tenant-a',
            'created_by_user_id' => 1,
            'category' => 'teknis',
            'impact' => 'sebagian_terhambat',
            'priority' => 'normal',
            'subject' => 'Lampiran untuk dukungan',
            'description' => 'Keterangan masalah dengan lampiran.',
            'status' => 'open',
        ]);
        $attachment = $ticket->attachments()->create([
            'tenant_id' => 'tenant-a',
            'uploaded_by_user_id' => 1,
            'path' => 'platform-support/tenant-a/tickets/'.$ticket->getKey().'/bukti.pdf',
            'original_name' => 'bukti.pdf',
            'mime' => 'application/pdf',
            'size' => 1024,
            'sha256' => str_repeat('a', 64),
        ]);

        $this->assertInstanceOf(PlatformSupportAttachment::class, $attachment);
        $this->assertSame('tenant-a', $attachment->tenant_id);
        $this->assertSame($ticket->getKey(), $attachment->platform_support_ticket_id);
        $this->assertCount(1, PlatformSupportTicket::query()->forTenant('tenant-a')->with('attachments')->firstOrFail()->attachments);
        $this->assertCount(0, PlatformSupportTicket::query()->forTenant('tenant-b')->with('attachments')->get());
    }

    private function announcement(array $attributes = []): PlatformAnnouncement
    {
        return PlatformAnnouncement::query()->create(array_merge([
            'target_scope' => 'all',
            'title' => 'Informasi platform',
            'body' => 'Isi informasi platform.',
            'category' => 'informasi',
            'priority' => 'normal',
            'status' => 'published',
            'published_at' => now()->subMinute(),
            'ends_at' => null,
        ], $attributes));
    }
}
