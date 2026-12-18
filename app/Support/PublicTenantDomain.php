<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;
use Stancl\Tenancy\Database\Models\Domain;

/**
 * Guard tunggal untuk permukaan publik tenant.
 *
 * Host di bawah domain platform boleh langsung tampil. Domain custom wajib
 * melewati verifikasi kepemilikan, termasuk baris legacy dengan type yang
 * keliru. Domain `sistem`, host central, host asing, dan tenant nonaktif tidak
 * boleh dirender sebagai situs publik.
 */
final class PublicTenantDomain
{
    public static function resolve(Request $request): Domain
    {
        abort_unless(
            ! in_array($request->getHost(), config('tenancy.central_domains', []), true),
            404
        );

        /** @var Domain|null $domain */
        $domain = Domain::query()->where('domain', $request->getHost())->first();
        abort_unless($domain !== null, 404);
        abort_unless(in_array((string) $domain->type, ['subdomain', 'website'], true), 404);

        if (! PlatformTenantDomain::isManagedHost((string) $domain->domain)) {
            abort_unless(filled($domain->verified_at), 404);
        }

        $tenant = $domain->tenant;
        abort_unless($tenant !== null, 404);
        abort_unless((bool) $tenant->is_active, 503, 'Website pesantren sedang tidak aktif. Silakan hubungi admin.');

        // Middleware telemetry dapat membedakan website publik tenant dari
        // domain sistem tanpa melakukan query domain tambahan setelah response.
        $request->attributes->set('platform_public_tenant_website', true);

        return $domain;
    }
}
