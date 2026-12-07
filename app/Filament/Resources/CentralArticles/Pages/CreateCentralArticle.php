<?php

namespace App\Filament\Resources\CentralArticles\Pages;

use App\Filament\Resources\CentralArticles\CentralArticleResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCentralArticle extends CreateRecord
{
    protected static string $resource = CentralArticleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by_user_id'] = auth()->id();
        $data['updated_by_user_id'] = auth()->id();
        $data['published_by_user_id'] = ($data['status'] ?? 'draft') === 'published' ? auth()->id() : null;
        $data['published_at'] = ($data['status'] ?? 'draft') === 'published' ? ($data['published_at'] ?? now()) : null;
        return $data;
    }
}
