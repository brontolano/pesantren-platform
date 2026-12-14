<?php

namespace App\Filament\Resources\CentralArticles\Pages;

use App\Filament\Resources\CentralArticles\CentralArticleResource;
use App\Filament\Resources\CentralArticles\Concerns\ValidatesCentralArticleSchedule;
use App\Services\CentralArticleConcurrencyGuard;
use App\Services\CentralMediaLibrary;
use App\Services\CentralArticleRevisionService;
use App\Support\CentralBlogAccess;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;

class EditCentralArticle extends EditRecord
{
    use ValidatesCentralArticleSchedule;

    protected static string $resource = CentralArticleResource::class;

    protected bool $isAutosaving = false;

    protected function hasUnsavedDataChangesAlert(): bool
    {
        return true;
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('previewDraft')
                ->label('Pratinjau draf')
                ->icon('heroicon-o-eye')
                ->tooltip('Membuka versi terakhir yang tersimpan. Simpan perubahan terlebih dahulu untuk memperbarui pratinjau.')
                ->visible(fn (): bool => CentralBlogAccess::can(auth()->user(), CentralBlogAccess::PREVIEW))
                ->url(fn (): string => route('public.blog.preview', $this->getRecord()->getKey()))
                ->openUrlInNewTab(),
        ];
    }

    public function getFooter(): ?View
    {
        return view('filament.resources.central-articles.editor-status');
    }

    public function autosave(): void
    {
        if ($this->isAutosaving) {
            return;
        }

        $this->isAutosaving = true;

        try {
            $this->save(shouldRedirect: false, shouldSendSavedNotification: false);
        } catch (ValidationException $exception) {
            $this->dispatch('central-article-autosave-failed');

            throw $exception;
        } finally {
            $this->isAutosaving = false;
        }
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['editor_loaded_at'] = app(CentralArticleConcurrencyGuard::class)
            ->token($this->getRecord());

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $record = $this->getRecord();
        app(CentralArticleConcurrencyGuard::class)->assertUnchanged(
            $record,
            is_string($data['editor_loaded_at'] ?? null) ? $data['editor_loaded_at'] : null,
        );
        $this->registerUploadedCover($data);

        if ($record->status === 'published') {
            $record->forceFill([
                'draft_title' => $data['title'] ?? null,
                'draft_slug' => $data['slug'] ?? null,
                'draft_excerpt' => $data['excerpt'] ?? null,
                'draft_content' => $data['content'] ?? null,
                'draft_featured_image_url' => array_key_exists('featured_image_url', $data)
                    ? $data['featured_image_url']
                    : $record->featured_image_url,
                'draft_featured_alt_text' => $this->hasFeaturedCover($data, $record)
                    ? (string) ($data['featured_alt_text'] ?? '')
                    : null,
                'draft_featured_media_id' => $data['featured_media_id'] ?? null,
                'draft_featured_media_cleared' => array_key_exists('featured_media_id', $data)
                    && $data['featured_media_id'] === null,
                'draft_meta_title' => $data['meta_title'] ?? null,
                'draft_meta_description' => $data['meta_description'] ?? null,
                'draft_updated_at' => now(),
                'draft_updated_by_user_id' => auth()->id(),
                'updated_by_user_id' => auth()->id(),
            ])->saveQuietly();

            return [
                'status' => 'published',
                'updated_by_user_id' => auth()->id(),
            ];
        }

        $data['updated_by_user_id'] = auth()->id();
        unset($data['editor_loaded_at']);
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
            $data['published_at'] = null;
            $data['published_by_user_id'] = null;
        }

        if (in_array($status, ['published', 'scheduled'], true)) {
            app(CentralMediaLibrary::class)->assertPublishableContent(
                $data['content'] ?? null,
                isset($data['featured_media_id']) ? (int) $data['featured_media_id'] : null,
            );
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $article = $this->getRecord();
        $library = app(CentralMediaLibrary::class);

        if ($article->status === 'published') {
            $library->syncArticleReferences($article, 'draft', $article->draft_content);
            $library->syncFeaturedReference($article, 'draft', $article->draft_featured_media_cleared ? null : $article->draft_featured_media_id);
        } elseif ($article->status === 'scheduled') {
            $library->syncArticleReferences($article, 'published', $article->content);
            $library->syncFeaturedReference($article, 'published', $article->featured_media_id);
        } else {
            $library->syncArticleReferences($article, 'draft', $article->content);
            $library->syncFeaturedReference($article, 'draft', $article->featured_media_id);
        }

        $this->form->fillPartially([
            'editor_loaded_at' => app(CentralArticleConcurrencyGuard::class)->token($article->fresh()),
        ], ['editor_loaded_at']);

        if ($this->isAutosaving) {
            $this->dispatch('central-article-autosaved', at: now()->format('H:i'));

            return;
        }

        app(CentralArticleRevisionService::class)->record(
            $article,
            $article->status === 'published' && $article->hasDraftChanges() ? 'draft_saved' : 'saved',
        );

        $title = $article->status === 'published' && $article->hasDraftChanges()
            ? 'Perubahan draf tersimpan'
            : ($article->status === 'draft' ? 'Draf tersimpan' : 'Artikel terjadwal tersimpan');

        Notification::make()
            ->title($title)
            ->body('Terakhir disimpan pukul '.now()->format('H:i').' WIB.')
            ->success()
            ->send();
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

    /** @param array<string, mixed> $data */
    private function hasFeaturedCover(array $data, \App\Models\CentralArticle $record): bool
    {
        return filled($data['featured_media_id'] ?? null)
            || filled($data['featured_image_url'] ?? null)
            || $record->featured_media_id !== null
            || filled($record->featured_image_url);
    }
}
