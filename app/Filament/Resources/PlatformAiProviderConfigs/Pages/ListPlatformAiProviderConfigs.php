<?php

namespace App\Filament\Resources\PlatformAiProviderConfigs\Pages;

use App\Filament\Resources\PlatformAiProviderConfigs\PlatformAiProviderConfigResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListPlatformAiProviderConfigs extends ListRecords
{
    protected static string $resource = PlatformAiProviderConfigResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')
                ->label('Buat provider AI tenant')
                ->url(url('/platform/platform-ai-provider-configs/create')),
        ];
    }
}
