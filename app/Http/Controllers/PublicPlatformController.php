<?php

namespace App\Http\Controllers;

use App\Models\PlatformAnnouncement;
use App\Models\PlatformInstitutionLead;
use App\Support\PublicTenantDomain;
use App\Support\TenantCustomizationRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use App\Services\PlatformInstitutionActivationService;
use Modules\PPDB\Http\Controllers\LandingRegistrationController;

class PublicPlatformController extends Controller
{
    public function page(string $page = 'home'): View
    {
        $this->ensureCentralHost(request());

        abort_unless(in_array($page, ['home', 'platform', 'layanan', 'cara-kerja', 'untuk-lembaga', 'status', 'bantuan', 'keamanan', 'tentang', 'kontak', 'privasi', 'ketentuan', 'aksesibilitas'], true), 404);

        if (in_array($page, ['tentang', 'kontak'], true)) {
            return view('public.'.($page === 'tentang' ? 'about' : 'contact'), compact('page'));
        }

        $publicStatuses = collect();
        $publicStatusesAvailable = true;

        if ($page === 'status') {
            try {
                $publicQuery = PlatformAnnouncement::query()->publicStatus();
                $currentStatuses = (clone $publicQuery)
                    ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))
                    ->latest('published_at')
                    ->limit(30)
                    ->get();
                $archivedStatuses = (clone $publicQuery)
                    ->whereNotNull('ends_at')
                    ->where('ends_at', '<=', now())
                    ->latest('ends_at')
                    ->limit(30)
                    ->get();
                $publicStatuses = $currentStatuses->concat($archivedStatuses);
            } catch (\Throwable $exception) {
                report($exception);
                $publicStatusesAvailable = false;
            }
        }

        return view('public.platform', compact('page', 'publicStatuses', 'publicStatusesAvailable'));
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
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'location' => ['nullable', 'string', 'max:255'],
            'need' => ['required', 'string', 'max:2000'],
            'consent' => ['accepted'],
            'idempotency_key' => ['required', 'string', 'max:80'],
        ]);

        $data['whatsapp'] = filled($data['whatsapp'] ?? null) ? trim((string) $data['whatsapp']) : null;
        $data['location'] = filled($data['location'] ?? null) ? trim((string) $data['location']) : null;
        $data['source'] = 'website';

        try {
            $lead = PlatformInstitutionLead::firstOrCreate(
                ['idempotency_key' => $data['idempotency_key']],
                [...$data, 'reference' => 'PO-'.strtoupper(Str::random(10))]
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

        return redirect()->route('public.register')
            ->with('reference', $lead->reference);
    }

    public function activation(Request $request): View
    {
        $this->ensureCentralHost($request);
        $token = trim((string) $request->query('token'));
        $state = app(PlatformInstitutionActivationService::class)->inspect($token);
        $workspaceLoginUrl = null;
        $tenant = $state['lead']?->tenant;
        if ($state['status'] === PlatformInstitutionActivationService::STATUS_ACTIVE && $tenant !== null) {
            $domain = $tenant->domains()->where('is_primary', true)->value('domain');
            if (is_string($domain) && $domain !== '') {
                $workspaceLoginUrl = 'https://'.$domain.'/admin';
            }
        }

        return view('public.activation', compact('state', 'token', 'workspaceLoginUrl'));
    }

    public function activate(Request $request): RedirectResponse
    {
        $this->ensureCentralHost($request);
        $data = $request->validate([
            'token' => ['required', 'string', 'size:64', 'regex:/^[a-f0-9]+$/i'],
            'password' => ['required', 'confirmed', 'string', 'min:12', 'max:72'],
        ]);
        $result = app(PlatformInstitutionActivationService::class)->activate(
            $data['token'],
            Hash::make($data['password']),
        );

        return redirect()->route('public.activation', ['token' => $data['token']])
            ->with('activation_status', $result['status']);
    }

    public function resendActivation(Request $request): RedirectResponse
    {
        $this->ensureCentralHost($request);
        $data = $request->validate(['token' => ['required', 'string', 'size:64', 'regex:/^[a-f0-9]+$/i']]);
        $result = app(PlatformInstitutionActivationService::class)->resend($data['token']);

        return redirect()->route('public.activation', ['token' => $data['token']])
            ->with('activation_status', $result['status'])
            ->with('delivery_status', $result['delivery_status'] ?? null);
    }

    private function ensureCentralHost(Request $request): void
    {
        abort_unless(in_array($request->getHost(), config('tenancy.central_domains', []), true), 404);
    }
}
