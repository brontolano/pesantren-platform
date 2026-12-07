<?php

namespace App\Filament\Resources\CentralArticles\Pages;

use App\Filament\Resources\CentralArticles\CentralArticleResource;
use Filament\Resources\Pages\EditRecord;

class EditCentralArticle extends EditRecord
{
    protected static string $resource = CentralArticleResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['updated_by_user_id'] = auth()->id();
        if (($data['status'] ?? 'draft') === 'published') {
            $data['published_at'] ??= now();
            $data['published_by_user_id'] ??= auth()->id();
        } else {
            $data['published_at'] = null;
            $data['published_by_user_id'] = null;
        }
        return $data;
    }
}
