<?php

namespace App\Filament\Resources\PlatformBroadcasts\Pages;

use App\Filament\Resources\PlatformBroadcasts\PlatformBroadcastResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPlatformBroadcasts extends ListRecords
{
    protected static string $resource = PlatformBroadcastResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Buat broadcast')];
    }
}
