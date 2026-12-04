<?php

namespace App\Http\Controllers;

use App\Models\PlatformInstitutionLead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicPlatformController extends Controller
{
    public function page(string $page = 'home'): View
    {
        abort_unless(in_array($page, ['home', 'platform', 'layanan', 'cara-kerja', 'untuk-lembaga', 'status', 'bantuan', 'kontak', 'privasi', 'ketentuan', 'aksesibilitas'], true), 404);

        return view('public.platform', compact('page'));
    }

    public function register(): View
    {
        return view('public.register');
    }

    public function store(Request $request): RedirectResponse
    {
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

        $lead = PlatformInstitutionLead::firstOrCreate(
            ['idempotency_key' => $data['idempotency_key']],
            [...$data, 'reference' => 'PO-'.strtoupper(Str::random(10)), 'source' => $request->string('source')->toString() ?: 'website']
        );

        return redirect()->route('public.register')->with('reference', $lead->reference);
    }
}
