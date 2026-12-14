<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Modules\Kesantrian\Models\Santri;
use Modules\Notifikasi\Jobs\BroadcastWaJob;
use Modules\Notifikasi\Models\BroadcastWa;
use Modules\Notifikasi\Models\TemplateNotifikasi;
use Modules\Notifikasi\Services\BroadcastWaService;
use Modules\Notifikasi\Services\EmailNotificationService;
use Tests\TestCase;

class NotifikasiServiceTest extends TestCase
{
    private Tenant $tenant;

    /** @var array<int, string> */
    private array $createdTenantIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'pgsql');
        Config::set('database.connections.pgsql.host', env('TEST_DB_HOST', env('DB_HOST', '127.0.0.1')));
        Config::set('database.connections.pgsql.port', env('TEST_DB_PORT', env('DB_PORT', '5432')));
        Config::set('database.connections.pgsql.database', env('TEST_DB_DATABASE', 'pesantren_platform_test'));
        Config::set('database.connections.pgsql.username', env('TEST_DB_USERNAME', env('DB_USERNAME', 'postgres')));
        Config::set('database.connections.pgsql.password', env('TEST_DB_PASSWORD', env('DB_PASSWORD', 'secret')));

        Artisan::call('migrate:fresh', ['--force' => true]);

        $tenantId = 'notif-a-'.Str::lower(Str::random(8));
        $this->tenant = Tenant::create(['id' => $tenantId, 'name' => 'Pesantren Notif']);
        $this->createdTenantIds[] = $tenantId;
        $this->tenant->domains()->create(['domain' => $tenantId]);
        tenancy()->initialize($this->tenant);
        $this->seedTenantRow($this->tenant);
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }

        Tenant::query()->whereIn('id', $this->createdTenantIds)->get()->each->delete();

        parent::tearDown();
    }

    public function test_wa_broadcast_kirim_ke_target_group(): void
    {
        Http::fake([
            '*' => Http::response(['status' => 'sent'], 200),
        ]);

        config()->set('notifikasi.n8n_webhook_url', 'https://example.test/webhook/notifikasi');

        Santri::create([
            'nis' => 'NOT001',
            'nama' => 'Ahmad',
            'tanggal_lahir' => '2012-01-01',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
            'no_hp_wali' => '628111111111',
            'nama_ayah' => 'Bapak Ahmad',
        ]);

        Santri::create([
            'nis' => 'NOT002',
            'nama' => 'Fatimah',
            'tanggal_lahir' => '2012-02-01',
            'jenis_kelamin' => 'P',
            'status' => 'aktif',
            'no_hp_wali' => '628122222222',
            'nama_ibu' => 'Ibu Fatimah',
        ]);

        $template = TemplateNotifikasi::create([
            'kode_template' => 'tagihan-reminder',
            'judul' => 'Reminder Tagihan',
            'isi' => 'Assalamu alaikum {{nama_wali}}, tagihan {{nama_santri}} sudah jatuh tempo.',
            'channel' => 'wa',
        ]);

        $broadcast = BroadcastWa::create([
            'template_id' => $template->id,
            'target_group' => 'wali',
            'filter_criteria' => [],
            'status' => 'draft',
        ]);

        $result = app(BroadcastWaService::class)->execute($broadcast);

        $this->assertSame(2, $result['total']);
        $this->assertSame(2, $result['sent']);
        $this->assertSame(0, $result['failed']);
        $this->assertDatabaseCount('log_notifikasi', 2);
        $this->assertDatabaseHas('log_notifikasi', [
            'broadcast_id' => $broadcast->id,
            'status' => 'sent',
            'target' => '628111111111',
        ]);

        Http::assertSentCount(2);
    }

    public function test_log_tercatat_sent_dan_failed(): void
    {
        Http::fake([
            '*' => Http::sequence()
                ->push(['status' => 'sent'], 200)
                ->pushStatus(500),
        ]);

        config()->set('notifikasi.n8n_webhook_url', 'https://example.test/webhook/notifikasi');

        Santri::create([
            'nis' => 'LOG001',
            'nama' => 'Ali',
            'tanggal_lahir' => '2012-03-01',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
            'no_hp_wali' => '628133333333',
        ]);

        Santri::create([
            'nis' => 'LOG002',
            'nama' => 'Aisyah',
            'tanggal_lahir' => '2012-04-01',
            'jenis_kelamin' => 'P',
            'status' => 'aktif',
            'no_hp_wali' => '628144444444',
        ]);

        $template = TemplateNotifikasi::create([
            'kode_template' => 'pengumuman',
            'judul' => 'Pengumuman',
            'isi' => 'Pesan untuk {{nama_santri}}',
            'channel' => 'wa',
        ]);

        $broadcast = BroadcastWa::create([
            'template_id' => $template->id,
            'target_group' => 'santri',
            'status' => 'draft',
        ]);

        $result = app(BroadcastWaService::class)->execute($broadcast);

        $this->assertSame(1, $result['sent']);
        $this->assertSame(1, $result['failed']);
        $this->assertDatabaseHas('log_notifikasi', [
            'broadcast_id' => $broadcast->id,
            'status' => 'sent',
        ]);
        $this->assertDatabaseHas('log_notifikasi', [
            'broadcast_id' => $broadcast->id,
            'status' => 'failed',
        ]);
    }

    public function test_queue_broadcast_dispatches_job_ke_queue_redis(): void
    {
        Queue::fake();

        $template = TemplateNotifikasi::create([
            'kode_template' => 'queue-reminder',
            'judul' => 'Queue Reminder',
            'isi' => 'Pesan queue',
            'channel' => 'wa',
        ]);

        $broadcast = BroadcastWa::create([
            'template_id' => $template->id,
            'target_group' => 'custom',
            'filter_criteria' => ['targets' => ['628155555555']],
            'status' => 'draft',
        ]);

        app(BroadcastWaService::class)->queue($broadcast);

        $tenantAId = (string) $this->tenant->getTenantKey();
        Queue::assertPushed(BroadcastWaJob::class, function (BroadcastWaJob $job) use ($broadcast, $tenantAId): bool {
            return $job->broadcastId === $broadcast->id
                && $job->tenantId === $tenantAId
                && $job->queue === 'broadcast';
        });
        $this->assertDatabaseHas('broadcast_wa', [
            'id' => $broadcast->id,
            'status' => 'queued',
        ]);

        tenancy()->end();

        $tenantBId = $this->tenant->id.'-b';
        $tenantB = Tenant::create(['id' => $tenantBId, 'name' => 'Pesantren Notif B']);
        $this->createdTenantIds[] = $tenantBId;
        $tenantB->domains()->create(['domain' => $tenantBId]);
        tenancy()->initialize($tenantB);
        $this->seedTenantRow($tenantB);

        $templateB = TemplateNotifikasi::create([
            'kode_template' => 'queue-reminder-b',
            'judul' => 'Queue Reminder B',
            'isi' => 'Pesan queue B',
            'channel' => 'wa',
        ]);

        $broadcastB = BroadcastWa::create([
            'template_id' => $templateB->id,
            'target_group' => 'custom',
            'filter_criteria' => ['targets' => ['628166666666']],
            'status' => 'draft',
        ]);

        app(BroadcastWaService::class)->queue($broadcastB);

        $tenantBId = (string) $tenantB->getTenantKey();
        Queue::assertPushed(BroadcastWaJob::class, function (BroadcastWaJob $job) use ($broadcastB, $tenantBId): bool {
            return $job->broadcastId === $broadcastB->id
                && $job->tenantId === $tenantBId
                && $job->queue === 'broadcast';
        });
        $this->assertDatabaseHas('broadcast_wa', [
            'id' => $broadcastB->id,
            'status' => 'queued',
        ]);
    }

    public function test_email_notification_send_via_smtp_laravel(): void
    {
        Mail::fake();

        $template = TemplateNotifikasi::create([
            'kode_template' => 'email-reminder',
            'judul' => 'Halo {{nama_user}}',
            'isi' => 'Ini pengingat untuk {{nama_user}}.',
            'channel' => 'email',
        ]);

        app(EmailNotificationService::class)->send($template, 'wali@example.test', [
            'nama_user' => 'Wali Santri',
        ]);

        Mail::assertSentCount(1);
        $this->assertDatabaseHas('log_notifikasi', [
            'template_id' => $template->id,
            'channel' => 'email',
            'target' => 'wali@example.test',
            'status' => 'sent',
        ]);
    }

    private function seedTenantRow(Tenant $tenant): void
    {
        DB::connection('tenant')->table('tenants')->updateOrInsert(
            ['id' => $tenant->id],
            [
                'name' => $tenant->name,
                'is_active' => true,
                'data' => json_encode([]),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        );
    }
}
