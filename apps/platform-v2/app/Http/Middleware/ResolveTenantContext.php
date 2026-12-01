<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use App\Models\TenantDomain;
use App\Services\Tenancy\TenantConnection;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenantContext
{
    public function __construct(private readonly TenantConnection $connection) {}

    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower(rtrim($request->getHost(), '.'));
        $publicDomain = TenantDomain::query()->where('domain', $host)->where('purpose', 'public')->first();
        if ($publicDomain) {
            abort_unless($publicDomain->verified_at !== null, 404, 'Domain situs publik belum terverifikasi.');
            $path = trim($request->path(), '/');
            abort_unless($path === '' || $path === 'logo' || preg_match('/^p\/[a-z0-9]+(?:-[a-z0-9]+)*$/', $path) === 1, 404);

            $organization = Organization::query()->findOrFail($publicDomain->organization_id);
            abort_unless($organization->setup_state === 'ready', 404, 'Situs publik organisasi belum tersedia.');
            abort_unless($organization->service_state === 'active', 404, 'Situs publik organisasi tidak tersedia.');

            $this->connection->clear();
            app()->forgetInstance('current-organization');

            return $next($request);
        }

        $domain = TenantDomain::query()->where('domain', $host)->where('purpose', 'login')->where('is_canonical', true)->first();
        $tenantPath = str_starts_with(trim($request->path(), '/'), 'pondok');

        if (! $domain && $tenantPath && app()->environment('local') && in_array($host, ['127.0.0.1', 'localhost', '::1'], true)) {
            $domain = TenantDomain::query()->where('domain', config('tenancy.demo_domain'))->where('purpose', 'login')->where('is_canonical', true)->first();
        }

        if (! $domain) {
            abort_unless(! $tenantPath, 404, 'Organisasi pada domain ini tidak ditemukan.');
            $this->connection->clear();
            app()->forgetInstance('current-organization');

            return $next($request);
        }

        abort_unless($domain->verified_at !== null, 404, 'Domain login belum terverifikasi.');
        abort_unless($tenantPath, 404, 'Domain login hanya menerima rute ruang kerja pesantren.');

        $organization = Organization::query()->findOrFail($domain->organization_id);
        abort_unless($organization->setup_state === 'ready', 404, 'Ruang kerja organisasi belum tersedia.');
        abort_unless($organization->service_state === 'active', 403, 'Layanan organisasi sedang tidak aktif.');

        $this->connection->forOrganization($organization);
        app()->instance('current-organization', $organization);

        try {
            return $next($request);
        } finally {
            $this->connection->clear();
            app()->forgetInstance('current-organization');
        }
    }
}
