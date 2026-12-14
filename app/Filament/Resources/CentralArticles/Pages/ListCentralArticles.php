<?php

namespace App\Filament\Resources\CentralArticles\Pages;

use App\Filament\Resources\CentralArticles\CentralArticleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListCentralArticles extends ListRecords
{
    protected static string $resource = CentralArticleResource::class;

    protected function getHeaderActions(): array { return [CreateAction::make()->label('Buat artikel pusat')]; }

    /**
     * Tab status mengikuti alur editorial Blog Pusat: semua, draf,
     * terjadwal, dan terbit.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'semua' => Tab::make('Semua'),
            'draf' => Tab::make('Draf')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'draft')),
            'terjadwal' => Tab::make('Terjadwal')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'scheduled')),
            'terbit' => Tab::make('Terbit')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'published')),
        ];
    }
}
