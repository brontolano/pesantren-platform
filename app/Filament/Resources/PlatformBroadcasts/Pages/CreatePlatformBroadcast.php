<?php

namespace App\Filament\Resources\PlatformBroadcasts\Pages;

use App\Filament\Resources\PlatformBroadcasts\PlatformBroadcastResource;
use App\Models\PlatformBroadcast;
use Filament\Resources\Pages\CreateRecord;

class CreatePlatformBroadcast extends CreateRecord
{
    protected static string $resource = PlatformBroadcastResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['status'] = PlatformBroadcast::STATUS_DRAFT;
        $data['created_by_user_id'] = auth()->id();
        $data['updated_by_user_id'] = auth()->id();

        return $data;
    }
}
