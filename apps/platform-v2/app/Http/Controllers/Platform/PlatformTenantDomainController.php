<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\TenantDomain;
use App\Services\Tenancy\DomainTxtRecordResolver;
use App\Support\PlatformAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PlatformTenantDomainController extends Controller
{
    private const CHALLENGE_TTL_DAYS = 7;

    public function issue(Organization $organization, Request $request, PlatformAudit $audit): RedirectResponse
    {
        $domain = $this->selectedDomain($organization, $request);
        abort_if($domain->verified_at !== null, 409, 'Domain ini sudah terverifikasi.');

        $token = Str::random(48);
        $expiresAt = now()->addDays(self::CHALLENGE_TTL_DAYS);
        $domain->forceFill([
            'verification_token_hash' => hash('sha256', $token),
            'verification_issued_at' => now(),
            'verification_expires_at' => $expiresAt,
        ])->save();

        $audit->record('organization.domain_verification_issued', $organization->id, [
            'domain' => $domain->domain,
            'purpose' => $domain->purpose,
            'expires_at' => $expiresAt->toIso8601String(),
        ], TenantDomain::class, $domain->id, $request->user('platform'));

        return back()->with('domain_verification', [
            'organization_id' => $organization->id,
            'domain_id' => $domain->id,
            'purpose' => $domain->purpose,
            'domain' => $domain->domain,
            'host' => '_pesantren-online-verification.'.$domain->domain,
            'value' => 'pesantren-online-verification='.$token,
            'expires_at' => $expiresAt->timezone('Asia/Jakarta')->format('d M Y H:i').' WIB',
        ])->with('success', 'Catatan TXT verifikasi dibuat. Tambahkan ke DNS domain, lalu jalankan pemeriksaan.');
    }

    public function verify(Organization $organization, Request $request, DomainTxtRecordResolver $resolver, PlatformAudit $audit): RedirectResponse
    {
        $domain = $this->selectedDomain($organization, $request);
        if ($domain->verified_at !== null) {
            return back()->with('success', 'Domain sudah terverifikasi.');
        }

        $hash = $domain->verification_token_hash;
        if (! $hash || ! $domain->verification_expires_at || $domain->verification_expires_at->isPast()) {
            return back()->with('error', 'Tantangan verifikasi tidak ada atau sudah kedaluwarsa. Buat catatan TXT baru, lalu coba lagi.');
        }

        $token = $request->validate([
            'verification_token' => ['required', 'string', 'size:48', 'alpha_num'],
            'domain_id' => ['nullable', 'integer', 'min:1'],
        ])['verification_token'];
        $expected = 'pesantren-online-verification='.$token;
        $values = $resolver->values('_pesantren-online-verification.'.$domain->domain);

        $matched = false;
        foreach ($values as $value) {
            if (hash_equals($expected, $value) && hash_equals($hash, hash('sha256', $token))) {
                $matched = true;
                break;
            }
        }

        if (! $matched) {
            return back()->with('error', 'Catatan TXT belum cocok atau belum terlihat di DNS. Periksa nama dan nilainya, tunggu propagasi, lalu coba lagi.');
        }

        DB::connection('central')->transaction(function () use ($organization, $domain, $audit, $request, $hash): void {
            $locked = TenantDomain::query()->lockForUpdate()->findOrFail($domain->id);
            abort_unless($locked->organization_id === $organization->id && $locked->purpose === $domain->purpose, 409);
            abort_unless(hash_equals($hash, (string) $locked->verification_token_hash), 409, 'Tantangan verifikasi sudah diganti. Periksa tantangan terbaru.');
            abort_if($locked->verification_expires_at?->isPast() ?? true, 409, 'Tantangan verifikasi sudah kedaluwarsa. Buat catatan TXT baru.');
            $locked->forceFill([
                'verified_at' => now(),
                'verification_token_hash' => null,
                'verification_issued_at' => null,
                'verification_expires_at' => null,
            ])->save();
            $audit->record('organization.domain_verified', $organization->id, [
                'domain' => $locked->domain,
                'purpose' => $locked->purpose,
            ], TenantDomain::class, $locked->id, $request->user('platform'));
        });

        $message = $domain->purpose === 'login'
            ? 'Domain berhasil diverifikasi. Penyiapan tenant kini dapat dilanjutkan.'
            : 'Domain situs publik berhasil diverifikasi. Domain ini hanya melayani halaman publik.';

        return back()->with('success', $message);
    }

    private function selectedDomain(Organization $organization, Request $request): TenantDomain
    {
        $query = TenantDomain::query()->where('organization_id', $organization->id);
        if ($request->filled('domain_id')) {
            return $query->whereKey($request->integer('domain_id'))->firstOrFail();
        }

        return $query->where('domain', $organization->canonical_domain)
            ->where('purpose', 'login')
            ->where('is_canonical', true)
            ->firstOrFail();
    }
}
