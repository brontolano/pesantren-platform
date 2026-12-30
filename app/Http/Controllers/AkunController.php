<?php

namespace App\Http\Controllers;

use App\Services\PlatformDemoApplicantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * F4 — Halaman akun lintas-peran (/akun): profil + ubah password.
 * Dapat diakses oleh SIAPA PUN user tenant yang login (guru, kasir,
 * pimpinan, wali, pengelola_uks, dll) — tidak terikat satu portal,
 * hanya middleware `auth`, tanpa permission khusus.
 */
class AkunController extends Controller
{
    public function profil(Request $request): SymfonyResponse|JsonResponse
    {
        $user = $request->user();
        $this->pastikanUserTenant($user);

        $payload = [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone ?? null,
            ],
            'from' => $request->query('from'),
            'application' => app(PlatformDemoApplicantService::class)->statusFor($user),
            // F6 — Web Push opt-in: kunci publik VAPID (kosong = tombol
            // disembunyikan, sama seperti pola PortalWaliNotificationController).
            'vapidPublicKey' => (string) config('services.webpush.public_key'),
        ];
        if (! $request->expectsJson()) return response()->file(base_path('frontend/central/out/akun/index.html'));
        return response()->json($payload);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->pastikanUserTenant($user);

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors([
                'current_password' => 'Kata sandi saat ini tidak sesuai.',
            ])->withInput($request->except(['password', 'password_confirmation', 'current_password']));
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
        ])->save();

        return back()->with('flash', [
            'success' => 'Kata sandi berhasil diperbarui.',
        ]);
    }

    public function resubmitApplication(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->pastikanUserTenant($user);

        $data = $request->validate([
            'organization' => ['required', 'string', 'max:180'],
            'institution_type' => ['required', 'string', 'max:80'],
            'contact_name' => ['required', 'string', 'max:120'],
            'whatsapp' => ['required', 'string', 'max:30'],
            'location' => ['required', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'unit_count' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'need' => ['required', 'string', 'max:2000'],
            'idempotency_key' => ['required', 'string', 'max:120'],
        ]);

        app(PlatformDemoApplicantService::class)->resubmit($user, $data);

        return back()->with('flash', [
            'success' => 'Pengajuan ulang tersimpan. Tim akan memeriksanya sebagai pengajuan baru.',
        ]);
    }

    private function pastikanUserTenant(?\App\Models\User $user): void
    {
        abort_unless(
            $user !== null
                && tenancy()->initialized
                && (string) $user->tenant_id === (string) tenant()->getTenantKey(),
            403,
        );
    }
}
