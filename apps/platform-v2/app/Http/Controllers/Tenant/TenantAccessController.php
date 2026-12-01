<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\TenantDomain;
use App\Support\DomainCanonicalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TenantAccessController extends Controller
{
    public function create(): View
    {
        return view('auth.tenant-domain-login');
    }

    public function redirectToTenant(Request $request, DomainCanonicalizer $canonicalizer): RedirectResponse
    {
        $validated = $request->validate([
            'canonical_domain' => ['required', 'string', 'max:253'],
        ]);

        $domain = $canonicalizer->normalize($validated['canonical_domain']);
        $tenantDomain = TenantDomain::query()
            ->where('domain', $domain)
            ->where('is_canonical', true)
            ->whereNotNull('verified_at')
            ->whereHas('organization', static fn ($query) => $query
                ->where('canonical_domain', $domain)
                ->where('setup_state', 'ready')
                ->where('service_state', 'active'))
            ->first();

        if (! $tenantDomain) {
            return back()
                ->withInput()
                ->withErrors([
                    'canonical_domain' => 'Domain lembaga belum siap untuk masuk. Periksa kembali domain yang diberikan admin Anda.',
                ]);
        }

        $scheme = $request->isSecure() || app()->environment('production') ? 'https' : 'http';

        return redirect()->away($scheme.'://'.$tenantDomain->domain.'/pondok/login');
    }
}
