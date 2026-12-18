<?php

namespace App\Filament\Resources\Tenants\Pages;

use App\Filament\Resources\Tenants\TenantResource;
use App\Models\Tenant;
use App\Models\User;
use App\Services\PlatformTenantManagementService;
use App\Support\PlatformTenantDomain;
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
            ?? PlatformTenantDomain::subdomain((string) $this->record->getKey());
        $data['website_domain'] = $this->record->domains()->where('type', 'website')->value('domain');
        $data['sistem_domain'] = $this->record->domains()->where('type', 'sistem')->value('domain');

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $actor = auth()->user();
        abort_unless($record instanceof Tenant && $actor instanceof User, 403);

        return app(PlatformTenantManagementService::class)->update($record, $data, $actor);
    }
}
