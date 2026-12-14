<?php

namespace App\Filament\Resources\CentralMediaFiles\Pages;

use App\Filament\Resources\CentralMediaFiles\CentralMediaFileResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCentralMediaFiles extends ListRecords
{
    protected static string $resource = CentralMediaFileResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Unggah media')];
    }
}
