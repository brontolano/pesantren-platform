<?php

namespace App\Services;

use App\Mail\PlatformInstitutionActivationMail;
use App\Models\PlatformInstitutionActivationToken;
use App\Models\PlatformInstitutionLead;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use App\Support\PlatformTenantDomain;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class PlatformInstitutionActivationService
{
    public const TTL_DAYS = 7;

    public const STATUS_VALID = 'valid';

    public const STATUS_INVALID = 'invalid';

    public const STATUS_REPLACED = 'replaced';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_EMAIL_CONFLICT = 'email_conflict';

    /**
     * Terima pengajuan yang sudah berstatus accepted dan kirim token terbaru.
     * Token polos hanya hidup selama pemanggilan ini agar dapat masuk ke email.
     *
     * @return array{status:string, expires_at:Carbon, delivery_status:string}
     */
    public function issue(PlatformInstitutionLead $lead, string $trigger = 'accepted', ?User $actor = null): array
    {
        $now = now();
        $expiresAt = $now->copy()->addDays(self::TTL_DAYS);
        $plainToken = bin2hex(random_bytes(32));

        /** @var PlatformInstitutionActivationToken $token */
        $token = DB::connection($this->centralConnection())->transaction(function () use ($lead, $now, $expiresAt, $plainToken, $trigger, $actor): PlatformInstitutionActivationToken {
            $lockedLead = PlatformInstitutionLead::query()->lockForUpdate()->findOrFail($lead->getKey());

            if ($lockedLead->tenant_id !== null || $lockedLead->activation_activated_at !== null) {
                return PlatformInstitutionActivationToken::query()
                    ->where('platform_institution_lead_id', $lockedLead->getKey())
                    ->latest('id')
                    ->firstOrFail();
            }

            PlatformInstitutionActivationToken::query()
                ->where('platform_institution_lead_id', $lockedLead->getKey())
                ->whereNull('revoked_at')
                ->whereNull('used_at')
                ->update(['revoked_at' => $now, 'updated_at' => $now]);

            $created = PlatformInstitutionActivationToken::query()->create([
                'platform_institution_lead_id' => $lockedLead->getKey(),
                'token_hash' => hash('sha256', $plainToken),
                'expires_at' => $expiresAt,
                'delivery_trigger' => $trigger,
                'delivery_status' => 'pending',
            ]);

            $lockedLead->forceFill(['activation_sent_at' => $now])->save();
            app(AuditLogger::class)->log('institution_lead.activation_token_issued', $actor, $created, [
                'lead_reference' => $lockedLead->reference,
                'activation_token_id' => $created->getKey(),
                'delivery_trigger' => $trigger,
                'delivery_status' => 'pending',
                'expires_at' => $expiresAt->toIso8601String(),
            ]);

            return $created;
        });

        if ($token->used_at !== null || $token->lead?->tenant_id !== null) {
            return [
                'status' => self::STATUS_ACTIVE,
                'expires_at' => $token->expires_at,
                'delivery_status' => (string) $token->delivery_status,
            ];
        }

        $deliveryStatus = 'sent';
        try {
            $freshLead = $lead->fresh() ?? $lead;
            Mail::to($freshLead->email)->send(new PlatformInstitutionActivationMail(
                $freshLead,
                route('public.activation', ['token' => $plainToken]),
                $expiresAt->translatedFormat('d F Y H:i'),
            ));
        } catch (Throwable $exception) {
            $deliveryStatus = 'failed';
            $token->forceFill([
                'delivery_status' => 'failed',
                'delivery_attempted_at' => now(),
                'delivery_error' => class_basename($exception),
            ])->save();
            Log::warning('Pengiriman tautan aktivasi lembaga gagal.', [
                'lead_reference' => $lead->reference,
                'exception' => class_basename($exception),
            ]);
        }

        if ($deliveryStatus === 'sent') {
            $token->forceFill([
                'delivery_status' => 'sent',
                'delivery_attempted_at' => now(),
                'delivery_error' => null,
            ])->save();
        }

        return [
            'status' => self::STATUS_VALID,
            'expires_at' => $expiresAt,
            'delivery_status' => $deliveryStatus,
        ];
    }

    /** @return array{status:string, lead:?PlatformInstitutionLead, token:?PlatformInstitutionActivationToken} */
    public function inspect(string $plainToken): array
    {
        $token = $this->findToken($plainToken);

        if ($token === null) {
            return ['status' => self::STATUS_INVALID, 'lead' => null, 'token' => null];
        }

        $lead = $token->lead;
        if ($lead?->tenant_id !== null || $token->used_at !== null) {
            return ['status' => self::STATUS_ACTIVE, 'lead' => $lead, 'token' => $token];
        }
        if ($token->revoked_at !== null) {
            return ['status' => self::STATUS_REPLACED, 'lead' => $lead, 'token' => $token];
        }
        if ($token->isExpired()) {
            return ['status' => self::STATUS_EXPIRED, 'lead' => $lead, 'token' => $token];
        }
        if ($lead?->status !== 'accepted') {
            return ['status' => self::STATUS_INVALID, 'lead' => $lead, 'token' => $token];
        }

        return ['status' => self::STATUS_VALID, 'lead' => $lead, 'token' => $token];
    }

    /** @return array{status:string, delivery_status?:string} */
    public function resend(string $plainToken): array
    {
        $inspection = $this->inspect($plainToken);
        $lead = $inspection['lead'];

        if ($inspection['status'] === self::STATUS_ACTIVE) {
            return ['status' => self::STATUS_ACTIVE];
        }
        if (! $lead instanceof PlatformInstitutionLead || $lead->status !== 'accepted') {
            return ['status' => self::STATUS_INVALID];
        }

        $result = $this->issue($lead, 'requested_by_applicant');

        return [
            'status' => $result['status'],
            'delivery_status' => $result['delivery_status'],
        ];
    }

    public function replaceEmail(PlatformInstitutionLead $lead, string $email): PlatformInstitutionLead
    {
        $email = Str::lower(trim($email));

        if ($lead->tenant_id !== null || $lead->status !== 'accepted') {
            throw new RuntimeException('Email hanya dapat diganti sebelum ruang kerja diaktifkan.');
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages(['email' => 'Alamat email pengganti tidak valid.']);
        }

        if (User::withoutGlobalScopes()->where('email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => 'Alamat email tersebut sudah digunakan akun lain.']);
        }

        $lead->forceFill(['email' => $email])->save();

        return $lead->fresh();
    }

    /** @return array{status:string, tenant:?Tenant} */
    public function activate(string $plainToken, ?string $passwordHash = null): array
    {
        $hash = hash('sha256', trim($plainToken));

        $activate = function () use ($hash, $passwordHash): array {
            // Lock hanya melindungi satu proses aktivasi per token. Provisioning
            // sengaja berada di luar transaksi pusat karena TenantProvisioner
            // membuat database PostgreSQL baru, dan CREATE DATABASE tidak boleh
            // dijalankan di dalam transaction block.
            $context = DB::transaction(function () use ($hash, $passwordHash): array {
                /** @var PlatformInstitutionActivationToken|null $token */
                $token = PlatformInstitutionActivationToken::query()
                    ->where('token_hash', $hash)
                    ->lockForUpdate()
                    ->first();

                if ($token === null) {
                    return ['status' => self::STATUS_INVALID, 'tenant' => null];
                }

                /** @var PlatformInstitutionLead $lead */
                $lead = PlatformInstitutionLead::query()->lockForUpdate()->findOrFail($token->platform_institution_lead_id);
                if ($lead->tenant_id !== null) {
                    return ['status' => self::STATUS_ACTIVE, 'tenant' => $lead->tenant];
                }
                if ($token->revoked_at !== null) {
                    return ['status' => self::STATUS_REPLACED, 'tenant' => null];
                }
                if ($token->isExpired()) {
                    return ['status' => self::STATUS_EXPIRED, 'tenant' => null];
                }
                if ($lead->status !== 'accepted') {
                    return ['status' => self::STATUS_INVALID, 'tenant' => null];
                }

                if (User::withoutGlobalScopes()->where('email', $lead->email)->exists()) {
                    return ['status' => self::STATUS_EMAIL_CONFLICT, 'tenant' => null];
                }

                $effectivePasswordHash = $passwordHash ?: $lead->password_hash;
                if (! is_string($effectivePasswordHash) || $effectivePasswordHash === '') {
                    return ['status' => self::STATUS_INVALID, 'tenant' => null];
                }

                return [
                    'status' => 'provision',
                    'token_id' => (int) $token->getKey(),
                    'lead_id' => (int) $lead->getKey(),
                    'tenant_id' => $this->tenantIdFor($lead),
                    'organization' => (string) $lead->organization,
                    'email' => (string) $lead->email,
                    'password_hash' => $effectivePasswordHash,
                    'location' => $lead->location,
                    'latitude' => $lead->latitude,
                    'longitude' => $lead->longitude,
                ];
            });

            if ($context['status'] !== 'provision') {
                return $context;
            }

            $tenant = Tenant::query()->find($context['tenant_id']);
            $createdTenant = false;

            try {
                if ($tenant === null) {
                    $tenant = Tenant::query()->create(array_merge([
                        'id' => $context['tenant_id'],
                        'name' => $context['organization'],
                        'is_active' => true,
                        'status' => 'active',
                    ], array_filter([
                        'contact_address' => $context['location'],
                        'location_latitude' => $context['latitude'],
                        'location_longitude' => $context['longitude'],
                    ], static fn (mixed $value): bool => $value !== null && $value !== '')));
                    $createdTenant = true;
                    $tenant->domains()->updateOrCreate(
                        ['domain' => PlatformTenantDomain::subdomain($context['tenant_id'])],
                        ['type' => 'subdomain', 'is_primary' => true],
                    );
                    app(TenantProvisioner::class)->provision(
                        $tenant,
                        $context['email'],
                        null,
                        $context['password_hash'],
                    );
                    app(PlatformTenantLocationHistoryService::class)->record($tenant, null, 'activation');
                }

                return DB::transaction(function () use ($context, $tenant): array {
                    $token = PlatformInstitutionActivationToken::query()->lockForUpdate()->findOrFail($context['token_id']);
                    $lead = PlatformInstitutionLead::query()->lockForUpdate()->findOrFail($context['lead_id']);

                    if ($lead->tenant_id !== null) {
                        return ['status' => self::STATUS_ACTIVE, 'tenant' => $lead->tenant];
                    }
                    if ($token->revoked_at !== null || $token->isExpired() || $lead->status !== 'accepted') {
                        return ['status' => self::STATUS_INVALID, 'tenant' => null];
                    }

                    $lead->forceFill([
                        'tenant_id' => $tenant->getKey(),
                        'activation_activated_at' => now(),
                        'password_hash' => null,
                    ])->save();
                    $token->forceFill(['used_at' => now()])->save();

                    return ['status' => self::STATUS_ACTIVE, 'tenant' => $tenant->fresh()];
                });
            } catch (Throwable $exception) {
                if ($createdTenant && isset($tenant)) {
                    try {
                        $tenant->delete();
                    } catch (Throwable $cleanupException) {
                        Log::error('Cleanup tenant aktivasi gagal setelah provisioning.', [
                            'tenant_id' => $tenant->getKey(),
                            'lead_id' => $context['lead_id'],
                            'exception' => class_basename($cleanupException),
                        ]);
                    }
                }

                throw $exception;
            }
        };

        $store = Cache::store()->getStore();
        if ($store instanceof LockProvider) {
            return $store->lock('platform-activation:'.$hash, 300)->block(15, $activate);
        }

        return $activate();
    }

    private function findToken(string $plainToken): ?PlatformInstitutionActivationToken
    {
        $plainToken = trim($plainToken);
        if ($plainToken === '' || ! preg_match('/^[a-f0-9]{64}$/i', $plainToken)) {
            return null;
        }

        return PlatformInstitutionActivationToken::query()
            ->with(['lead.tenant'])
            ->where('token_hash', hash('sha256', $plainToken))
            ->first();
    }

    private function tenantIdFor(PlatformInstitutionLead $lead): string
    {
        $base = Str::slug($lead->organization);
        $base = trim(Str::limit($base !== '' ? $base : 'mitra', 45, ''), '-');
        $base = $base !== '' ? $base : 'mitra';
        $candidate = $base;

        if (Tenant::query()->whereKey($candidate)->exists()) {
            $suffix = Str::lower(Str::substr($lead->reference, -8));
            $candidate = trim(Str::limit($base, 35, ''), '-').'-'.$suffix;
        }

        return trim(Str::limit($candidate, 63, ''), '-');
    }

    private function centralConnection(): string
    {
        return (string) config('tenancy.database.central_connection', config('database.default'));
    }
}
