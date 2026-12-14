<?php

namespace App\Filament\Resources\CentralArticles\Pages;

use App\Filament\Resources\CentralArticles\CentralArticleResource;
use App\Filament\Resources\CentralArticles\Concerns\ValidatesCentralArticleSchedule;
use App\Services\CentralMediaLibrary;
use App\Services\CentralArticleRevisionService;
use App\Support\CentralBlogAccess;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateCentralArticle extends CreateRecord
{
    use ValidatesCentralArticleSchedule;

    protected static string $resource = CentralArticleResource::class;

    protected function hasUnsavedDataChangesAlert(): bool
    {
        return true;
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return null;
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->registerUploadedCover($data);
        $data['created_by_user_id'] = auth()->id();
        $data['updated_by_user_id'] = auth()->id();

        $status = $data['status'] ?? 'draft';
        if ($status !== 'draft') {
            abort_unless(CentralBlogAccess::can(auth()->user(), CentralBlogAccess::PUBLISH), 403);
        }
        $this->assertCentralArticlePublicationData($data);

        if ($status === 'published') {
            $data['published_at'] = $data['published_at'] ?? now();
            $data['published_by_user_id'] = auth()->id();
        } elseif ($status === 'scheduled') {
            $data['published_by_user_id'] = auth()->id();
        } else {
            $data['status'] = 'draft';
            $data['published_at'] = null;
            $data['published_by_user_id'] = null;
        }

        if (in_array($data['status'], ['published', 'scheduled'], true)) {
            app(CentralMediaLibrary::class)->assertPublishableContent(
                $data['content'] ?? null,
                isset($data['featured_media_id']) ? (int) $data['featured_media_id'] : null,
            );
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        $library = app(CentralMediaLibrary::class);
        $version = in_array($this->record->status, ['published', 'scheduled'], true) ? 'published' : 'draft';

        $library->syncArticleReferences(
            $this->record,
            $version,
            $this->record->content,
        );
        $library->syncFeaturedReference($this->record, $version, $this->record->featured_media_id);
        app(CentralArticleRevisionService::class)->record(
            $this->record,
            $this->record->status === 'published' ? 'published' : ($this->record->status === 'scheduled' ? 'scheduled' : 'created'),
        );

        if ($this->record->status === 'draft') {
            Notification::make()
                ->title('Draf tersimpan')
                ->body('Terakhir disimpan pukul '.now()->format('H:i').' WIB.')
                ->success()
                ->send();
        }
    }

    /** @param array<string, mixed> $data */
    private function registerUploadedCover(array &$data): void
    {
        $path = is_array($data['featured_upload'] ?? null)
            ? ($data['featured_upload'][0] ?? null)
            : ($data['featured_upload'] ?? null);

        if (is_string($path) && $path !== '') {
            $media = app(CentralMediaLibrary::class)->registerStoredPath(
                $path,
                is_array($data['featured_upload_original_name'] ?? null)
                    ? ($data['featured_upload_original_name'][0] ?? null)
                    : ($data['featured_upload_original_name'] ?? null),
                auth()->id(),
            );
            $data['featured_media_id'] = $media->getKey();
        }

        unset($data['featured_upload'], $data['featured_upload_original_name']);
    }
}
