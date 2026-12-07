<?php

namespace App\Http\Controllers;

use App\Models\PlatformInstitutionLead;
use App\Support\PublicTenantDomain;
use App\Support\TenantCustomizationRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Modules\PPDB\Http\Controllers\LandingRegistrationController;

class PublicPlatformController extends Controller
{
    public function page(string $page = 'home'): View
    {
        abort_unless(in_array($page, ['home', 'platform', 'layanan', 'cara-kerja', 'untuk-lembaga', 'status', 'bantuan', 'tentang', 'kontak', 'privasi', 'ketentuan', 'aksesibilitas'], true), 404);

        if (in_array($page, ['tentang', 'kontak'], true)) {
            return view('public.'.($page === 'tentang' ? 'about' : 'contact'), compact('page'));
        }

        return view('public.platform', compact('page'));
    }

    public function register(Request $request): View|RedirectResponse
    {
        if (! in_array($request->getHost(), config('tenancy.central_domains', []), true)) {
            // /daftar tenant tidak boleh menampilkan form konsultasi pusat.
            // Validasi host publik lebih dulu agar host asing/sistem tetap 404.
            PublicTenantDomain::resolve($request);

            return redirect()->to(
                TenantCustomizationRegistry::feature('ppdb_inline_admission')
                    ? '/#form-pendaftaran'
                    : '/ppdb'
            );
        }

        return view('public.register');
    }

    public function store(Request $request): RedirectResponse
    {
        // /daftar dipakai oleh dua wajah produk. Rute pusat terdaftar lebih
        // dulu daripada rute legacy tenant, jadi dispatch harus eksplisit agar
        // payload PPDB tenant tidak masuk ke validator lead platform.
        if (! in_array($request->getHost(), config('tenancy.central_domains', []), true)) {
            /** @var RedirectResponse $response */
            $response = app()->call(
                [LandingRegistrationController::class, 'store'],
                ['request' => $request],
            );

            return $response;
        }

        if ($request->filled('website')) {
            return back()->with('success', 'Permohonan diterima.');
        }

        $data = $request->validate([
            'organization' => ['required', 'string', 'max:180'],
            'institution_type' => ['required', 'string', 'max:80'],
            'contact_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180'],
            'whatsapp' => ['required', 'string', 'max:30'],
            'location' => ['required', 'string', 'max:120'],
            'unit_count' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'need' => ['required', 'string', 'max:2000'],
            'consent' => ['accepted'],
            'idempotency_key' => ['required', 'string', 'max:80'],
        ]);

        try {
            $lead = PlatformInstitutionLead::firstOrCreate(
                ['idempotency_key' => $data['idempotency_key']],
                [...$data, 'reference' => 'PO-'.strtoupper(Str::random(10)), 'source' => $request->string('source')->toString() ?: 'website']
            );
        } catch (QueryException $exception) {
            // Dua submit paralel dengan key yang sama boleh berlomba di antara
            // SELECT dan INSERT. Constraint unik tetap menjadi pagar terakhir;
            // ambil lead pemenang agar retry tidak berubah menjadi HTTP 500.
            if (! in_array((string) ($exception->errorInfo[0] ?? $exception->getCode()), ['23505', '23000', '19'], true)) {
                throw $exception;
            }

            $lead = PlatformInstitutionLead::query()
                ->where('idempotency_key', $data['idempotency_key'])
                ->first();

            if ($lead === null) {
                throw $exception;
            }
        }

        return redirect()->route('public.register')->with('reference', $lead->reference);
    }
}
