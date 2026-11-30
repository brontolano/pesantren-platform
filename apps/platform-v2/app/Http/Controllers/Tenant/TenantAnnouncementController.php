<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AnnouncementReceipt;
use App\Models\AuditEvent;
use App\Models\PlatformAnnouncement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TenantAnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        $organization = app('current-organization');
        $adminId = (int) $request->user('tenant')->getAuthIdentifier();
        $archived = $request->boolean('archived');
        $announcements = $this->visibleQuery($organization->getKey())
            ->when($archived,
                fn ($query) => $query->whereHas('receipts', fn ($receipt) => $receipt->where('organization_id', $organization->getKey())->where('tenant_admin_id', $adminId)->whereNotNull('archived_at')),
                fn ($query) => $query->where(fn ($visible) => $visible->where('urgency', 'mendesak')->orWhereDoesntHave('receipts', fn ($receipt) => $receipt->where('organization_id', $organization->getKey())->where('tenant_admin_id', $adminId)->whereNotNull('archived_at'))),
            )
            ->with(['receipts' => fn ($query) => $query->where('organization_id', $organization->getKey())->where('tenant_admin_id', $adminId)])
            ->latest('starts_at')->paginate(15)->withQueryString();
        $newCount = $this->visibleQuery($organization->getKey())
            ->whereDoesntHave('receipts', fn ($query) => $query->where('organization_id', $organization->getKey())->where('tenant_admin_id', $adminId)->whereNotNull('read_at'))
            ->count();

        return view('tenant.announcements.index', compact('organization', 'announcements', 'archived', 'newCount'));
    }

    public function show(PlatformAnnouncement $announcement, Request $request): View
    {
        $organization = app('current-organization');
        $adminId = (int) $request->user('tenant')->getAuthIdentifier();
        abort_unless($this->isVisible($announcement, $organization->getKey()), 404);

        DB::connection('central')->transaction(function () use ($announcement, $organization, $adminId): void {
            $now = now();
            DB::connection('central')->table('announcement_receipts')->insertOrIgnore([
                'platform_announcement_id' => $announcement->getKey(),
                'organization_id' => $organization->getKey(),
                'tenant_admin_id' => $adminId,
                'read_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::connection('central')->table('announcement_receipts')
                ->where('platform_announcement_id', $announcement->getKey())
                ->where('organization_id', $organization->getKey())
                ->where('tenant_admin_id', $adminId)
                ->whereNull('read_at')
                ->update(['read_at' => $now, 'updated_at' => $now]);
        });
        $receipt = AnnouncementReceipt::query()->where('platform_announcement_id', $announcement->getKey())
            ->where('organization_id', $organization->getKey())->where('tenant_admin_id', $adminId)->first();

        return view('tenant.announcements.show', compact('organization', 'announcement', 'receipt'));
    }

    public function archive(PlatformAnnouncement $announcement, Request $request): RedirectResponse
    {
        $organization = app('current-organization');
        $adminId = (int) $request->user('tenant')->getAuthIdentifier();
        abort_unless($this->isVisible($announcement, $organization->getKey()), 404);
        abort_if($announcement->urgency === 'mendesak', 422, 'Pengumuman mendesak tetap tersedia dan tidak dapat diarsipkan.');

        $now = now();
        DB::connection('central')->table('announcement_receipts')->insertOrIgnore([
            'platform_announcement_id' => $announcement->getKey(),
            'organization_id' => $organization->getKey(),
            'tenant_admin_id' => $adminId,
            'read_at' => $now,
            'archived_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::connection('central')->table('announcement_receipts')
            ->where('platform_announcement_id', $announcement->getKey())
            ->where('organization_id', $organization->getKey())
            ->where('tenant_admin_id', $adminId)
            ->update(['read_at' => DB::raw('COALESCE(read_at, CURRENT_TIMESTAMP)'), 'archived_at' => $now, 'updated_at' => $now]);
        AuditEvent::query()->create([
            'organization_id' => $organization->getKey(),
            'actor_type' => 'tenant_admin',
            'actor_id' => $adminId,
            'event' => 'platform.announcement_archived',
            'subject_type' => PlatformAnnouncement::class,
            'subject_id' => (string) $announcement->getKey(),
            'metadata' => ['urgency' => $announcement->urgency],
            'created_at' => $now,
        ]);

        return redirect()->route('tenant.announcements.index', ['archived' => true])->with('success', 'Pengumuman dipindahkan ke arsip Anda.');
    }

    private function visibleQuery(int $organizationId)
    {
        return PlatformAnnouncement::query()->where('state', 'published')
            ->where('starts_at', '<=', now())
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->whereHas('recipientOrganizations', fn ($query) => $query->where('organizations.id', $organizationId));
    }

    private function isVisible(PlatformAnnouncement $announcement, int $organizationId): bool
    {
        return $announcement->state === 'published'
            && $announcement->starts_at?->lte(now())
            && (! $announcement->expires_at || $announcement->expires_at->gt(now()))
            && $announcement->recipientOrganizations()->where('organizations.id', $organizationId)->exists();
    }
}
