<?php

namespace App\Services;

use App\Models\CentralArticle;
use App\Filament\RichContent\CentralEmbedBlock;
use App\Filament\RichContent\CentralMediaBlock;
use App\Filament\RichContent\CentralGalleryBlock;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/** Render central article content with safe media IDs and allowlisted embeds. */
final class CentralArticleContentRenderer
{
    private const ALLOWED_IFRAME_HOSTS = [
        'www.youtube-nocookie.com',
        'youtube-nocookie.com',
        'google.com',
        'www.google.com',
        'maps.google.com',
    ];

    public static function render(CentralArticle $article, string|array|null $content): string
    {
        if (blank($content)) {
            return '';
        }

        $rawHtml = RichContentRenderer::make($content)
            ->customBlocks([CentralEmbedBlock::class, CentralMediaBlock::class, CentralGalleryBlock::class])
            ->fileAttachmentProvider(new CentralMediaAttachmentProvider(app(CentralMediaLibrary::class), $article))
            ->toUnsafeHtml();

        return self::sanitizer()->sanitize($rawHtml);
    }

    private static function sanitizer(): HtmlSanitizer
    {
        $config = (new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->allowElement('audio', ['controls', 'preload', 'class', 'style'])
            ->allowElement('video', ['controls', 'preload', 'class', 'style'])
            ->allowElement('source', ['src', 'type'])
            ->allowElement('iframe', [
                'src', 'title', 'width', 'height', 'allow', 'allowfullscreen',
                'loading', 'referrerpolicy', 'style', 'class',
            ])
            ->allowAttribute('class', allowedElements: '*')
            ->allowAttribute('style', allowedElements: '*')
            ->forceAttribute('iframe', 'referrerpolicy', 'strict-origin-when-cross-origin')
            ->allowLinkSchemes(['https', 'http', 'mailto'])
            ->allowMediaSchemes(['https'])
            ->allowMediaHosts(self::ALLOWED_IFRAME_HOSTS)
            ->withMaxInputLength(500000);

        return new HtmlSanitizer($config);
    }
}
