<?php

namespace App\Filament\RichContent;

use App\Models\CentralMediaFile;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;

/** Insert an already-uploaded central media item as a safe content block. */
class CentralMediaBlock extends RichContentCustomBlock
{
    public static function getId(): string
    {
        return 'central_media';
    }

    public static function getLabel(): string
    {
        return 'Media dari pustaka pusat';
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action
            ->modalDescription('Pilih file dari Pustaka Media Pusat. File tetap privat sampai artikel terbit.')
            ->schema([
                Select::make('media_key')
                    ->label('Media')
                    ->options(fn (): array => CentralMediaFile::query()
                        ->whereIn('status', ['ready', 'scanning'])
                        ->orderBy('original_name')
                        ->pluck('original_name', 'key')
                        ->all())
                    ->searchable()
                    ->preload()
                    ->required(),
                Textarea::make('alt_text')
                    ->label('Teks alternatif / label')
                    ->rows(2)
                    ->maxLength(500),
                Textarea::make('caption')
                    ->label('Keterangan')
                    ->rows(2)
                    ->maxLength(500),
            ]);
    }

    /** @param array<string, mixed> $config */
    public static function toHtml(array $config, array $data): string
    {
        return static::render($config);
    }

    /** @param array<string, mixed> $config */
    public static function toPreviewHtml(array $config): string
    {
        return static::render($config);
    }

    /** @param array<string, mixed> $config */
    public static function getPreviewLabel(array $config): string
    {
        $media = static::media($config);

        return $media ? 'Media: '.$media->original_name : 'Media pusat (belum tersedia)';
    }

    /** @param array<string, mixed> $config */
    private static function render(array $config): string
    {
        $media = static::media($config);

        if (! $media) {
            return '<p>Media pusat tidak tersedia.</p>';
        }

        $url = e(route('public.blog.media', ['key' => $media->key]));
        $label = e((string) ($config['alt_text'] ?: $media->alt_text ?: $media->original_name));
        $caption = trim((string) ($config['caption'] ?? ''));
        $captionHtml = $caption === '' ? '' : '<figcaption>'.e($caption).'</figcaption>';
        $mime = e($media->mime_type);

        if (str_starts_with($media->mime_type, 'image/')) {
            return '<figure class="central-media central-media--image">'
                .'<img src="'.$url.'" alt="'.$label.'" loading="lazy">'.$captionHtml.'</figure>';
        }

        if (str_starts_with($media->mime_type, 'audio/')) {
            return '<figure class="central-media central-media--audio">'
                .'<audio controls preload="metadata"><source src="'.$url.'" type="'.$mime.'">'
                .'Audio tidak dapat diputar di perangkat ini.</audio>'.$captionHtml.'</figure>';
        }

        if (str_starts_with($media->mime_type, 'video/')) {
            return '<figure class="central-media central-media--video">'
                .'<video controls preload="metadata"><source src="'.$url.'" type="'.$mime.'">'
                .'Video tidak dapat diputar di perangkat ini.</video>'.$captionHtml.'</figure>';
        }

        return '<p class="central-media central-media--document">'
            .'<a href="'.$url.'" target="_blank" rel="noopener noreferrer">Buka lampiran: '.$label.'</a>'
            .($caption === '' ? '' : ' — '.e($caption)).'</p>';
    }

    /** @param array<string, mixed> $config */
    private static function media(array $config): ?CentralMediaFile
    {
        $key = $config['media_key'] ?? null;

        return is_string($key) && $key !== ''
            ? CentralMediaFile::query()->where('key', $key)->whereIn('status', ['ready', 'scanning'])->first()
            : null;
    }
}
