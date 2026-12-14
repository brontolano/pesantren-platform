<?php

namespace App\Filament\Resources\PlatformBroadcasts\Pages;

use App\Filament\Resources\PlatformBroadcasts\PlatformBroadcastResource;
use App\Models\PlatformBroadcast;
use Filament\Resources\Pages\EditRecord;

class EditPlatformBroadcast extends EditRecord
{
    protected static string $resource = PlatformBroadcastResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['status'] = $this->record->status;
        $data['updated_by_user_id'] = auth()->id();

        return $data;
    }

    protected function authorizeAccess(): void
    {
        abort_unless($this->record->status === PlatformBroadcast::STATUS_DRAFT, 403);
        parent::authorizeAccess();
    }
}
