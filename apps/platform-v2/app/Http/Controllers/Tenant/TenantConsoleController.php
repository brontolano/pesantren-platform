<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\TechnicalCheck;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class TenantConsoleController extends Controller
{
    public function dashboard(): View
    {
        $organization = app('current-organization');
        $modules = $organization->moduleEntitlements()
            ->with('module')
            ->get()
            ->pluck('module')
            ->filter(fn ($module) => $module && $module->available && $module->implemented)
            ->values();

        $domains = $organization->domains()
            ->with('latestWebsiteCheck')
            ->orderByDesc('is_canonical')
            ->orderBy('purpose')
            ->orderBy('domain')
            ->get(['id', 'domain', 'purpose', 'is_canonical', 'verified_at']);

        $latestHealthCheck = TechnicalCheck::query()
            ->where('organization_id', $organization->getKey())
            ->where('check_key', 'tenant_database')
            ->latest('checked_at')
            ->first(['state', 'checked_at']);

        $safeEvents = [
            'organization.created' => 'Ruang lembaga dibuat',
            'organization.setup_completed' => 'Penyiapan ruang selesai',
            'organization.service_state_changed' => 'Status layanan diperbarui',
            'organization.technical_check' => 'Pemeriksaan kesehatan dilakukan',
            'organization.website_check' => 'Status website berubah',
            'organization.domain_verification_issued' => 'Instruksi verifikasi domain dibuat',
            'organization.domain_verified' => 'Domain berhasil diverifikasi',
            'organization.module_enabled' => 'Modul layanan diaktifkan',
            'organization.module_disabled' => 'Modul layanan dinonaktifkan',
            'cms.site_published' => 'Situs lembaga diterbitkan',
            'cms.site_revision_restored' => 'Versi situs dipulihkan',
            'cms.site_page_published' => 'Halaman situs diterbitkan',
            'cms.site_page_revision_restored' => 'Versi halaman dipulihkan',
        ];

        $systemEvents = AuditEvent::query()
            ->where('organization_id', $organization->getKey())
            ->whereIn('event', array_keys($safeEvents))
            ->latest('created_at')
            ->limit(8)
            ->get(['event', 'created_at'])
            ->map(fn (AuditEvent $event): array => [
                'label' => $safeEvents[$event->event],
                'at' => $event->created_at,
            ]);

        AuditEvent::query()->create([
            'organization_id' => $organization->getKey(),
            'actor_type' => 'tenant_admin',
            'actor_id' => request()->user('tenant')?->getAuthIdentifier(),
            'event' => 'tenant.operations_dashboard_viewed',
            'subject_type' => 'organization_operations_summary',
            'subject_id' => (string) $organization->getKey(),
            'metadata' => ['domain_count' => $domains->count()],
            'created_at' => now(),
        ]);

        $healthCheckedAt = $latestHealthCheck?->checked_at;
        $healthIsFresh = $healthCheckedAt !== null && $healthCheckedAt->greaterThanOrEqualTo(Carbon::now()->subDay());

        return view('tenant.dashboard', [
            'organization' => $organization,
            'admin' => request()->user('tenant'),
            'modules' => $modules,
            'domains' => $domains,
            'latestHealthCheck' => $latestHealthCheck,
            'healthIsFresh' => $healthIsFresh,
            'systemEvents' => $systemEvents,
        ]);
    }
}
