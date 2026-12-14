<?php

namespace App\Filament\Resources\Tenants\Pages;

use App\Filament\Resources\Tenants\TenantResource;
use App\Models\Tenant;
use App\Services\AuditLogger;
use App\Services\PlatformTenantLocationHistoryService;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditTenant extends EditRecord
{
    protected static string $resource = TenantResource::class;

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()
            ->requiresConfirmation()
            ->modalHeading('Simpan perubahan tenant?')
            ->modalDescription('Perubahan identitas, status, atau pemetaan domain akan diterapkan ke tenant ini. Pastikan nilainya benar.')
            ->modalSubmitActionLabel('Ya, simpan perubahan');
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['contact_address'] = $data['contact_address']
            ?? $data['address']
            ?? $this->record->getAttribute('contact_address')
            ?? $this->record->getAttribute('address');
        unset($data['address']);

        $data['primary_domain'] = $this->record->domains()->where('type', 'subdomain')->value('domain')
            ?? $this->record->domains()->value('domain');
        $data['website_domain'] = $this->record->domains()->where('type', 'website')->value('domain');
        $data['sistem_domain'] = $this->record->domains()->where('type', 'sistem')->value('domain');

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Tenant $tenant */
        $tenant = $record;
        $before = $this->auditSnapshot($tenant);
        $primaryDomain = $data['primary_domain'] ?? null;
        $websiteDomain = $data['website_domain'] ?? null;
        $sistemDomain = $data['sistem_domain'] ?? null;
        unset($data['primary_domain'], $data['website_domain'], $data['sistem_domain']);
        if (array_key_exists('address', $data) && ! array_key_exists('contact_address', $data)) {
            $data['contact_address'] = $data['address'];
        }
        unset($data['address']);

        $record->update($data);
        foreach ([
            ['domain' => $primaryDomain, 'type' => 'subdomain'],
            ['domain' => $websiteDomain, 'type' => 'website'],
            ['domain' => $sistemDomain, 'type' => 'sistem'],
        ] as $mapping) {
            if (! filled($mapping['domain'])) {
                $record->domains()->where('type', $mapping['type'])->delete();

                continue;
            }

            $record->domains()->updateOrCreate(
                ['domain' => $mapping['domain']],
                [
                    'type' => $mapping['type'],
                    'is_primary' => $mapping['type'] !== 'subdomain' || (! filled($websiteDomain) && ! filled($sistemDomain)),
                ],
            );
        }

        $tenant->refresh();
        app(AuditLogger::class)->log(
            'tenant.updated',
            auth()->user(),
            $tenant,
            [
                'before' => $before,
                'after' => $this->auditSnapshot($tenant),
            ],
        );
        app(PlatformTenantLocationHistoryService::class)->record($tenant, auth()->user(), 'platform_edit');

        return $record;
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
