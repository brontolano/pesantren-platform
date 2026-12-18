<?php

namespace App\Filament\Resources\Tenants\Pages;

use App\Filament\Resources\Tenants\TenantResource;
use App\Models\User;
use App\Services\PlatformTenantManagementService;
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
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);

        $result = app(PlatformTenantManagementService::class)->create($data, $actor);
        $tenant = $result['tenant'];
        $credentials = $result['credentials'];

        if ($credentials['password'] !== null) {
            $managedDomain = $tenant->domains()->where('type', 'subdomain')->value('domain');
            Notification::make()
                ->title('Tenant siap — kredensial admin awal')
                ->body(
                    "URL login pertama: https://{$managedDomain}/admin\n".
                    "Login: {$credentials['email']}\n".
                    "Password: {$credentials['password']}\n\n".
                    'Hanya ditampilkan SEKALI. Berikan ke admin pesantren & minta ganti setelah login pertama.'
                )
                ->persistent()
                ->success()
                ->send();
        }

        return $tenant;
    }
}
