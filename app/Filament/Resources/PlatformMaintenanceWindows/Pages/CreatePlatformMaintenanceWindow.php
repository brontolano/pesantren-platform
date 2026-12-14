<?php

namespace App\Filament\Resources\PlatformMaintenanceWindows\Pages;

use App\Filament\Resources\PlatformMaintenanceWindows\PlatformMaintenanceWindowResource;
use App\Services\PlatformMaintenanceService;
use Filament\Resources\Pages\CreateRecord;

class CreatePlatformMaintenanceWindow extends CreateRecord
{
    protected static string $resource = PlatformMaintenanceWindowResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data = app(PlatformMaintenanceService::class)->prepareDraftAttributes($data);
        $data['created_by_user_id'] = auth()->id();
        $data['updated_by_user_id'] = auth()->id();

        return $data;
    }
}
