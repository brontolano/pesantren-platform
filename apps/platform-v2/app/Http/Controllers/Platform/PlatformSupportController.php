<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\TenantAdmin;
use App\Services\Tenancy\TenantConnection;
use App\Support\PlatformAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PlatformSupportController extends Controller
{
    public function organizations(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:160']]);
        $operator = DB::connection('central')->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $organizations = Organization::query()
            ->where('setup_state', 'ready')
            ->whereNotNull('tenant_database_name')
            ->when(trim((string) ($filters['q'] ?? '')) !== '', function ($builder) use ($filters, $operator): void {
                $term = '%'.trim($filters['q']).'%';
                $builder->where(fn ($nested) => $nested->where('name', $operator, $term)->orWhere('canonical_domain', $operator, $term));
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('platform.support-organizations', compact('organizations', 'filters'));
    }

    public function accounts(Organization $organization, Request $request, TenantConnection $connections, PlatformAudit $audit): View
    {
        abort_unless($organization->setup_state === 'ready' && $organization->tenant_database_name, 404);
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:160']]);
        $accounts = null;
        $databaseDriver = null;

        try {
            $connections->forOrganization($organization);
            $databaseDriver = DB::connection('tenant')->getDriverName();
            $operator = $databaseDriver === 'pgsql' ? 'ilike' : 'like';
            $accounts = TenantAdmin::query()
                ->when(trim((string) ($filters['q'] ?? '')) !== '', function ($builder) use ($filters, $operator): void {
                    $term = '%'.trim($filters['q']).'%';
                    $builder->where(fn ($nested) => $nested->where('name', $operator, $term)->orWhere('email', $operator, $term));
                })
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString();
        } finally {
            $connections->clear();
        }

        $audit->record('support.tenant_admins_viewed', $organization->id, [
            'result_count' => $accounts->total(),
            'search_used' => trim((string) ($filters['q'] ?? '')) !== '',
        ], Organization::class, $organization->getKey());

        return view('platform.support-accounts', compact('organization', 'accounts', 'filters'));
    }

    public function updateAccount(Organization $organization, int $tenantAdminId, Request $request, TenantConnection $connections, PlatformAudit $audit): RedirectResponse
    {
        abort_unless($organization->setup_state === 'ready' && $organization->tenant_database_name, 404);
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        $previous = null;

        try {
            $connections->forOrganization($organization);
            DB::connection('tenant')->transaction(function () use ($tenantAdminId, $data, &$previous): void {
                $account = TenantAdmin::query()->lockForUpdate()->findOrFail($tenantAdminId);
                $nextActive = (bool) $data['is_active'];
                $previous = $account->is_active;
                if ($previous && ! $nextActive) {
                    $otherActiveAdmins = TenantAdmin::query()
                        ->where('id', '<>', $account->getKey())
                        ->where('is_active', true)
                        ->count();
                    abort_if($otherActiveAdmins < 1, 409, 'Akun admin aktif terakhir tidak dapat dinonaktifkan. Tambahkan admin lain terlebih dahulu.');
                }
                $account->forceFill(['is_active' => $nextActive])->save();
            });
        } finally {
            $connections->clear();
        }

        if ($previous !== (bool) $data['is_active']) {
            $audit->record('support.tenant_admin_status_changed', $organization->id, [
                'from' => $previous,
                'to' => (bool) $data['is_active'],
            ], TenantAdmin::class, $tenantAdminId);
        }

        return redirect()->route('platform.support.accounts', $organization)->with('success', 'Status akun admin diperbarui.');
    }
}
