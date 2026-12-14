<?php

namespace App\Filament\Resources\Tenants\Pages;

use App\Filament\Resources\Tenants\TenantResource;
use App\Models\Tenant;
use App\Services\AuditLogger;
use App\Services\PlatformTenantLocationHistoryService;
use App\Services\TenantProvisioner;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateTenant extends CreateRecord
{
    protected static string $resource = TenantResource::class;

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()
            ->requiresConfirmation()
            ->modalHeading('Buat tenant baru?')
            ->modalDescription('Tenant, pemetaan domain, database, dan admin awal akan dibuat. Pastikan identitas serta domain sudah benar.')
            ->modalSubmitActionLabel('Ya, buat tenant');
    }

    protected function handleRecordCreation(array $data): Model
    {
        // Field domain bukan kolom tenant — keluarkan sebelum create.
        $domains = array_filter([
            $data['primary_domain'] ?? null,
            $data['website_domain'] ?? null,
            $data['sistem_domain'] ?? null,
        ]);
        $primaryDomain = $data['primary_domain'] ?? null;
        $websiteDomain = $data['website_domain'] ?? null;
        $sistemDomain = $data['sistem_domain'] ?? null;
        unset($data['primary_domain'], $data['website_domain'], $data['sistem_domain']);
        if (array_key_exists('address', $data) && ! array_key_exists('contact_address', $data)) {
            $data['contact_address'] = $data['address'];
        }
        unset($data['address']);

        /** @var Tenant $tenant */
        // create() memicu TenantCreated -> CreateDatabase + MigrateDatabase (sync).
        $tenant = static::getModel()::create($data);

        // Daftarkan SEMUA domain yang diisi (deduplikasi).
        foreach (array_unique($domains) as $domain) {
            $type = match ($domain) {
                $websiteDomain => 'website',
                $sistemDomain => 'sistem',
                default => 'subdomain',
            };

            $tenant->domains()->updateOrCreate(
                ['domain' => $domain],
                [
                    'type' => $type,
                    'is_primary' => $type !== 'subdomain' || count(array_unique($domains)) === 1,
                ]
            );
        }

        // Seed roles + baris tenant lokal + user admin (DRY via service bersama).
        $adminDomain = $sistemDomain ?? $websiteDomain ?? (($primaryDomain ?? $tenant->getKey()).'.localhost');
        $creds = app(TenantProvisioner::class)->provision($tenant, 'admin@'.$adminDomain);

        if ($creds['password'] !== null) {
            Notification::make()
                ->title('Tenant siap — kredensial admin awal')
                ->body(
                    "Login: {$creds['email']}\n".
                    "Password: {$creds['password']}\n\n".
                    'Hanya ditampilkan SEKALI. Berikan ke admin pesantren & minta ganti setelah login pertama.'
                )
                ->persistent()
                ->success()
                ->send();
        }

        app(AuditLogger::class)->log(
            'tenant.created',
            auth()->user(),
            $tenant,
            ['after' => $this->auditSnapshot($tenant)],
        );
        app(PlatformTenantLocationHistoryService::class)->record($tenant, auth()->user(), 'platform_create');

        return $tenant;
    }

    /** @return array<string, mixed> */
    private function auditSnapshot(Tenant $tenant): array
    {
        return [
            'id' => $tenant->getKey(),
            'name' => $tenant->name,
            'is_active' => (bool) $tenant->is_active,
            'contact_person' => $tenant->getAttribute('contact_person'),
            'contact_email' => $tenant->getAttribute('contact_email'),
            'contact_phone' => $tenant->getAttribute('contact_phone'),
            'contact_address' => $tenant->getAttribute('contact_address') ?? $tenant->getAttribute('address'),
            'location_latitude' => $tenant->getAttribute('location_latitude'),
            'location_longitude' => $tenant->getAttribute('location_longitude'),
            'domains' => $tenant->domains()
                ->get(['domain', 'type', 'is_primary', 'verified_at'])
                ->map(fn ($domain): array => [
                    'domain' => $domain->domain,
                    'type' => $domain->type,
                    'is_primary' => (bool) $domain->is_primary,
                    'verified_at' => filled($domain->verified_at) ? (string) $domain->verified_at : null,
                ])
                ->values()
                ->all(),
        ];
    }
}
