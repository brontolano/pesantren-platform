<?php

namespace App\Filament\Resources\CentralArticles\Pages;

use App\Filament\Resources\CentralArticles\CentralArticleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCentralArticles extends ListRecords
{
    protected static string $resource = CentralArticleResource::class;

    protected function getHeaderActions(): array { return [CreateAction::make()->label('Buat artikel pusat')]; }
}
