<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PlatformInstitutionLead;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Throwable;

/**
 * Jembatan aman antara pengajuan lembaga di koneksi pusat dan ruang demo.
 *
 * Pengajuan tetap menjadi data pusat. Akun demo hanya dibuat pada database
 * tenant demo dan tidak pernah membawa data pengajuan atau catatan pemeriksa
 * ke dalam ruang demo.
 */
final class PlatformDemoApplicantService
{
    /** @var array<string, string> */
    private const STATUS_LABELS = [
        'new' => 'Baru',
        'processing' => 'Diproses',
        'accepted' => 'Diterima',
        'rejected' => 'Ditolak',
        'active' => 'Aktif',
    ];

    /** @var array<string, string> */
    private const EDITABLE_FIELD_LABELS = [
        'organization' => 'Nama lembaga',
        'institution_type' => 'Jenis lembaga',
        'contact_name' => 'Nama kontak',
        'whatsapp' => 'WhatsApp',
        'location' => 'Lokasi',
        'latitude' => 'Lintang',
        'longitude' => 'Bujur',
        'unit_count' => 'Jumlah unit',
        'need' => 'Kebutuhan utama',
    ];

    public function provisionFor(PlatformInstitutionLead $lead): void
    {
        if (! filled($lead->email) || ! filled($lead->password_hash)) {
            return;
        }

        $tenantId = $this->demoTenantId();
        $demo = $this->centralTenants()->whereKey($tenantId)->first();

        // Pendaftaran pusat tetap berhasil bila fixture/runtime demo belum
        // tersedia. Operator dapat mengaktifkan akun demo setelah tenant siap.
        if (! $demo instanceof Tenant) {
            return;
        }

        try {
            $demo->run(function () use ($lead, $tenantId): void {
                $user = User::withoutGlobalScopes()->where('email', $lead->email)->first();

                if ($user === null) {
                    $user = User::withoutGlobalScopes()->create([
                        'name' => $lead->contact_name ?: 'Pengelola Demo',
                        'email' => $lead->email,
                        'password' => $lead->password_hash,
                        'tenant_id' => $tenantId,
                    ]);
                } elseif ((string) $user->tenant_id !== (string) $tenantId) {
                    // Jangan pernah memindahkan akun lintas tenant hanya karena
                    // email sama. Status demo akan tetap fail-closed.
                    return;
                }

                if (Role::query()->where('name', 'super_admin')->exists() && ! $user->hasRole('super_admin')) {
                    $user->assignRole('super_admin');
                }
            });
        } catch (Throwable $exception) {
            // Demo adalah fasilitas latihan; kegagalannya tidak boleh membuat
            // lead pusat hilang atau mengubah hasil pemeriksaan manual.
            Log::warning('Provisioning akun demo pendaftar gagal.', [
                'lead_reference' => $lead->reference,
                'exception' => class_basename($exception),
            ]);
        }
    }

    /** @return array<string, mixed>|null */
    public function statusFor(User $user): ?array
    {
        if (! tenancy()->initialized || ! filled($user->email)) {
            return null;
        }

        $tenantId = (string) tenant()->getTenantKey();
        $leads = $this->leadsFor($user->email, $tenantId)->get();

        if ($leads->isEmpty()) {
            return null;
        }

        $latest = $leads->first();
        $status = $latest->tenant_id !== null && (string) $latest->tenant_id === $tenantId
            ? 'active'
            : (string) $latest->status;

        $history = $leads->values()->map(function (PlatformInstitutionLead $lead, int $index) use ($leads, $tenantId): array {
            $status = $lead->tenant_id !== null && (string) $lead->tenant_id === $tenantId
                ? 'active'
                : (string) $lead->status;
            $previous = $leads->get($index + 1);

            return [
                'reference' => (string) $lead->reference,
                'status' => $status,
                'status_label' => self::STATUS_LABELS[$status] ?? $status,
                'is_resubmission' => $lead->previous_lead_id !== null,
                'rejection_reason' => $lead->status === 'rejected' ? $lead->rejection_reason : null,
                'created_at' => $lead->created_at?->format('d M Y H:i'),
                'fields' => $this->historyFields($lead),
                'changes' => $previous instanceof PlatformInstitutionLead
                    ? $this->changedFields($lead, $previous)
                    : [],
            ];
        })->all();

        return [
            'organization' => (string) $latest->organization,
            'reference' => (string) $latest->reference,
            'status' => $status,
            'status_label' => self::STATUS_LABELS[$status] ?? $status,
            'is_resubmission' => $latest->previous_lead_id !== null,
            'rejection_reason' => $status === 'rejected' ? $latest->rejection_reason : null,
            'created_at' => $latest->created_at?->format('d M Y H:i'),
            'updated_at' => $latest->updated_at?->format('d M Y H:i'),
            'can_resubmit' => $status === 'rejected' && $tenantId === $this->demoTenantId(),
            'demo_login_url' => $tenantId === $this->demoTenantId() ? $this->demoLoginUrl() : null,
            'fields' => $this->editableFields($latest),
            'history' => $history,
        ];
    }

    /**
     * Buat versi pengajuan baru dari versi terakhir yang ditolak.
     *
     * @param array<string, mixed> $data
     */
    public function resubmit(User $user, array $data): PlatformInstitutionLead
    {
        abort_unless(tenancy()->initialized, 403);

        $tenantId = (string) tenant()->getTenantKey();
        abort_unless($tenantId === $this->demoTenantId(), 403);

        $idempotencyKey = (string) ($data['idempotency_key'] ?? '');
        if ($idempotencyKey === '') {
            throw ValidationException::withMessages([
                'application' => 'Sesi pengajuan ulang tidak valid. Muat ulang Profil lalu coba lagi.',
            ]);
        }

        $central = $this->centralConnection();
        $existing = PlatformInstitutionLead::on($central)
            ->where('idempotency_key', $idempotencyKey)
            ->where('email', $user->email)
            ->first();

        if ($existing instanceof PlatformInstitutionLead) {
            return $existing;
        }

        $query = $this->leadsFor($user->email, $tenantId);
        $previous = $query->first();

        if (! $previous instanceof PlatformInstitutionLead || $previous->status !== 'rejected' || $previous->tenant_id !== null) {
            throw ValidationException::withMessages([
                'application' => 'Pengajuan ulang hanya tersedia setelah pengajuan terakhir ditolak.',
            ]);
        }

        return DB::connection($central)->transaction(function () use ($central, $previous, $user, $data, $idempotencyKey): PlatformInstitutionLead {
            $existing = PlatformInstitutionLead::on($central)
                ->where('idempotency_key', $idempotencyKey)
                ->where('email', $user->email)
                ->first();

            if ($existing instanceof PlatformInstitutionLead) {
                return $existing;
            }

            return PlatformInstitutionLead::on($central)->create([
                'reference' => 'PO-'.strtoupper(Str::random(10)),
                'idempotency_key' => $idempotencyKey,
                'organization' => (string) $data['organization'],
                'institution_type' => (string) $data['institution_type'],
                'contact_name' => (string) $data['contact_name'],
                'email' => (string) $user->email,
                'whatsapp' => (string) $data['whatsapp'],
                'location' => (string) $data['location'],
                'latitude' => filled($data['latitude'] ?? null) ? (string) $data['latitude'] : null,
                'longitude' => filled($data['longitude'] ?? null) ? (string) $data['longitude'] : null,
                'unit_count' => $data['unit_count'] ?? null,
                'need' => (string) $data['need'],
                'consent' => true,
                'source' => 'demo_profile_resubmission',
                'status' => 'new',
                'previous_lead_id' => $previous->getKey(),
                'password_hash' => $previous->password_hash,
            ]);
        });
    }

    public function demoLoginUrl(): ?string
    {
        $demo = $this->centralTenants()->whereKey($this->demoTenantId())->first();
        if (! $demo instanceof Tenant) {
            return null;
        }

        $domain = $demo->domains()
            ->whereIn('type', ['sistem', 'subdomain', 'website'])
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->value('domain');

        if (! is_string($domain) || trim($domain) === '') {
            return null;
        }

        $scheme = request()?->getScheme() ?: parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https';

        return $scheme.'://'.$domain.'/masuk';
    }

    private function demoTenantId(): string
    {
        return (string) config('demo.autologin_tenant', 'demo');
    }

    private function centralConnection(): string
    {
        return (string) config('tenancy.database.central_connection', config('database.default', 'central'));
    }

    /** @return Builder<PlatformInstitutionLead> */
    private function leadsFor(string $email, string $tenantId): Builder
    {
        $central = $this->centralConnection();

        return PlatformInstitutionLead::on($central)
            ->where('email', $email)
            ->when(
                $tenantId === $this->demoTenantId(),
                fn (Builder $query): Builder => $query->where(function (Builder $query): void {
                    $query->whereNull('tenant_id')->orWhere('tenant_id', $this->demoTenantId());
                }),
                fn (Builder $query): Builder => $query->where('tenant_id', $tenantId),
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /** @return array<string, mixed> */
    private function editableFields(PlatformInstitutionLead $lead): array
    {
        return [
            'organization' => (string) $lead->organization,
            'institution_type' => (string) $lead->institution_type,
            'contact_name' => (string) $lead->contact_name,
            'whatsapp' => (string) $lead->whatsapp,
            'location' => (string) $lead->location,
            'latitude' => $lead->latitude,
            'longitude' => $lead->longitude,
            'unit_count' => $lead->unit_count,
            'need' => (string) $lead->need,
            'idempotency_key' => 'platform-resubmit-'.$lead->getKey(),
        ];
    }

    /** @return list<array{field: string, label: string, old: ?string, new: ?string}> */
    private function changedFields(PlatformInstitutionLead $lead, PlatformInstitutionLead $previous): array
    {
        $changes = [];

        foreach (self::EDITABLE_FIELD_LABELS as $field => $label) {
            $old = $this->comparisonValue($previous->getAttribute($field));
            $new = $this->comparisonValue($lead->getAttribute($field));

            if ($old === $new) {
                continue;
            }

            $changes[] = [
                'field' => $field,
                'label' => $label,
                'old' => $old,
                'new' => $new,
            ];
        }

        return $changes;
    }

    /** @return list<array{field: string, label: string, value: ?string}> */
    private function historyFields(PlatformInstitutionLead $lead): array
    {
        return collect(self::EDITABLE_FIELD_LABELS)
            ->map(fn (string $label, string $field): array => [
                'field' => $field,
                'label' => $label,
                'value' => $this->comparisonValue($lead->getAttribute($field)),
            ])
            ->values()
            ->all();
    }

    private function comparisonValue(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (string) $value;
    }

    /** @return Builder<Tenant> */
    private function centralTenants(): Builder
    {
        return Tenant::on($this->centralConnection())->newQuery();
    }
}
