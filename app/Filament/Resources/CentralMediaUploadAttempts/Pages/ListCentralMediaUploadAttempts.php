<?php

namespace App\Filament\Resources\CentralMediaUploadAttempts\Pages;

use App\Filament\Resources\CentralMediaFiles\CentralMediaFileResource;
use App\Filament\Resources\CentralMediaUploadAttempts\CentralMediaUploadAttemptResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListCentralMediaUploadAttempts extends ListRecords
{
    protected static string $resource = CentralMediaUploadAttemptResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('library')
                ->label('Pustaka Media')
                ->icon('heroicon-o-photo')
                ->url(fn (): string => CentralMediaFileResource::getUrl('index')),
        ];
    }
}
