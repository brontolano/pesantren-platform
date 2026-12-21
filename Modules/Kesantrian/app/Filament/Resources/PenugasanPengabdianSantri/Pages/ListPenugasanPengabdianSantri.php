<?php

namespace Modules\Kesantrian\Filament\Resources\PenugasanPengabdianSantri\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Kesantrian\Filament\Resources\PenugasanPengabdianSantri\PenugasanPengabdianSantriResource;

class ListPenugasanPengabdianSantri extends ListRecords
{
    protected static string $resource = PenugasanPengabdianSantriResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
