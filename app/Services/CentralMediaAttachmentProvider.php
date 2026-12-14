<?php

namespace App\Services;

use App\Models\CentralArticle;
use App\Support\CentralBlogAccess;
use Filament\Forms\Components\RichEditor\FileAttachmentProviders\Contracts\FileAttachmentProvider;
use Filament\Forms\Components\RichEditor\RichContentAttribute;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class CentralMediaAttachmentProvider implements FileAttachmentProvider
{
    private ?RichContentAttribute $attribute = null;

    public function __construct(
        private readonly CentralMediaLibrary $library,
        private readonly ?CentralArticle $article = null,
    ) {}

    public function attribute(RichContentAttribute $attribute): static
    {
        $this->attribute = $attribute;

        return $this;
    }

    public function getFileAttachmentUrl(mixed $file): ?string
    {
        $media = $this->library->findByKey(is_string($file) ? $file : null);

        if ($media === null || ! in_array($media->status, ['ready', 'scanning'], true)) {
            return null;
        }

        if ($this->isPlatformEditor()) {
            return $this->library->url($media->key);
        }

        $article = $this->attribute?->getModel() instanceof CentralArticle
            ? $this->attribute->getModel()
            : $this->article;

        return $article instanceof CentralArticle && $this->library->isPublishedForArticle($article, $media->key)
            ? $this->library->url($media->key)
            : null;
    }

    public function saveUploadedFileAttachment(TemporaryUploadedFile $file): mixed
    {
        if (! $this->isPlatformEditor()) {
            throw new AuthorizationException('Hanya operator platform yang boleh mengunggah media Blog Pusat.');
        }

        return $this->library->storeUploadedFile($file, auth()->id())->key;
    }

    public function getDefaultFileAttachmentVisibility(): ?string
    {
        return 'private';
    }

    public function isExistingRecordRequiredToSaveNewFileAttachments(): bool
    {
        return false;
    }

    /** Do not silently delete library files when an editor changes content. */
    public function cleanUpFileAttachments(array $exceptIds): void {}

    private function isPlatformEditor(): bool
    {
        return CentralBlogAccess::can(auth()->user(), CentralBlogAccess::WRITE);
    }
}
