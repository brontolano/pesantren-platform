<?php

namespace App\Filament\Resources\PlatformMaintenanceWindows\Pages;

use App\Filament\Resources\PlatformMaintenanceWindows\PlatformMaintenanceWindowResource;
use App\Services\PlatformMaintenanceService;
use Filament\Resources\Pages\EditRecord;
use App\Services\PlatformMaintenanceDeliveryService;
use App\Models\PlatformMaintenanceWindow;

class EditPlatformMaintenanceWindow extends EditRecord
{
    protected static string $resource = PlatformMaintenanceWindowResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $service = app(PlatformMaintenanceService::class);
        $data = $this->record->status === PlatformMaintenanceWindow::STATUS_SCHEDULED
            ? $service->prepareScheduledAttributes($data)
            : $service->prepareDraftAttributes($data);
        $data['status'] = $this->record->status;
        $data['announced_at'] = $this->record->announced_at;
        $data['updated_by_user_id'] = auth()->id();

        return $data;
    }

    protected function afterSave(): void
    {
        if ($this->record->status !== PlatformMaintenanceWindow::STATUS_SCHEDULED
            || ! $this->record->wasChanged([
                'service_key', 'service_label', 'target_scope', 'tenant_id', 'title',
                'description', 'change_note', 'starts_at', 'ends_at', 'channels',
            ])) {
            return;
        }

        $this->record->increment('delivery_revision');
        $this->record->refresh();
        app(PlatformMaintenanceDeliveryService::class)->queueEvent(
            $this->record,
            PlatformMaintenanceDeliveryService::EVENT_CHANGED,
        );
    }
}
