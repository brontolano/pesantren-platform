<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;
use Stancl\Tenancy\Database\Models\Domain;

/**
 * Boundary untuk permukaan login/panel tenant.
 *
 * Host di bawah domain platform dikelola platform dan tidak memerlukan
 * challenge manual. Domain custom baru boleh dipakai untuk auth setelah
 * pemiliknya terverifikasi, termasuk baris legacy dengan type yang keliru.
 * Ini melindungi login dan panel yang sudah memiliki sesi dari domain yang
 * belum membuktikan kepemilikannya.
 */
final class TenantLoginDomain
{
    public static function resolve(Request $request): Domain
    {
        abort_unless(
            ! in_array($request->getHost(), config('tenancy.central_domains', []), true),
            404,
        );

        /** @var Domain|null $domain */
        $domain = Domain::query()->where('domain', $request->getHost())->first();
        abort_unless($domain !== null, 404);
        abort_unless(in_array((string) $domain->type, ['subdomain', 'website', 'sistem'], true), 404);

        if (! PlatformTenantDomain::isManagedHost((string) $domain->domain)) {
            abort_unless(filled($domain->verified_at), 404);
        }

        $tenant = $domain->tenant;
        abort_unless($tenant !== null, 404);
        abort_unless((bool) $tenant->is_active, 503, 'Akses pesantren sedang tidak aktif. Silakan hubungi admin.');

        return $domain;
    }
}
