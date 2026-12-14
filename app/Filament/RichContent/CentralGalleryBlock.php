<?php

namespace App\Filament\RichContent;

use App\Models\CentralMediaFile;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;

/** Insert an ordered, responsive gallery from the central media library. */
class CentralGalleryBlock extends RichContentCustomBlock
{
    public static function getId(): string
    {
        return 'central_gallery';
    }

    public static function getLabel(): string
    {
        return 'Galeri dari pustaka pusat';
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action
            ->fillForm(fn (array $arguments): array => static::formData($arguments['config'] ?? null))
            ->modalDescription('Pilih dua atau lebih gambar dari Pustaka Media Pusat. Urutan pilihan dipertahankan.')
            ->schema([
                Repeater::make('items')
                    ->label('Gambar galeri')
                    ->schema([
                        Select::make('media_key')
                            ->label('Gambar')
                            ->options(fn (): array => CentralMediaFile::query()
                                ->whereIn('status', ['ready', 'scanning'])
                                ->where('mime_type', 'like', 'image/%')
                                ->orderBy('original_name')
                                ->pluck('original_name', 'key')
                                ->all())
                            ->searchable()
                            ->preload()
                            ->required(),
                        Textarea::make('alt_text')
                            ->label('Teks alternatif')
                            ->rows(2)
                            ->maxLength(500),
                        Textarea::make('caption')
                            ->label('Keterangan')
                            ->rows(2)
                            ->maxLength(500),
                    ])
                    ->reorderableWithDragAndDrop()
                    ->reorderableWithButtons()
                    ->addActionLabel('Tambah gambar')
                    ->minItems(2)
                    ->maxItems(12)
                    ->required()
                    ->itemLabel(fn (array $state): ?string => static::mediaLabel($state['media_key'] ?? null))
                    ->helperText('Pilih minimal dua gambar. Urutan, teks alternatif, keterangan, dan penggantian tiap item dapat diubah.'),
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
        $count = count(static::items($config));

        return $count > 0 ? "Galeri pusat ({$count} gambar)" : 'Galeri pusat (belum tersedia)';
    }

    /** @param array<string, mixed> $config */
    private static function render(array $config): string
    {
        $galleryItems = static::items($config);
        $keys = array_values(array_filter(array_map(
            static fn (array $item): ?string => is_string($item['media_key'] ?? null) ? $item['media_key'] : null,
            $galleryItems,
        )));

        if ($keys === []) {
            return '<p>Galeri pusat belum memiliki gambar.</p>';
        }

        $mediaByKey = CentralMediaFile::query()
            ->whereIn('status', ['ready', 'scanning'])
            ->whereIn('key', $keys)
            ->get()
            ->keyBy('key');

        $items = [];
        foreach ($galleryItems as $galleryItem) {
            $key = $galleryItem['media_key'] ?? null;
            if (! is_string($key) || $key === '') {
                continue;
            }

            $media = $mediaByKey->get($key);
            if ($media === null || ! str_starts_with($media->mime_type, 'image/')) {
                continue;
            }

            $url = e(route('public.blog.media', ['key' => $media->key]));
            $alt = e((string) (($galleryItem['alt_text'] ?? '') ?: $media->alt_text ?: $media->original_name));
            $caption = trim((string) ($galleryItem['caption'] ?? ''));
            $captionHtml = $caption === '' ? '' : '<figcaption>'.e($caption).'</figcaption>';
            $items[] = '<figure class="central-gallery__item">'
                .'<img src="'.$url.'" alt="'.$alt.'" loading="lazy">'
                .$captionHtml
                .'</figure>';
        }

        if ($items === []) {
            return '<p>Gambar galeri pusat tidak tersedia.</p>';
        }

        return '<div class="central-gallery" role="group" aria-label="Galeri gambar">'
            .implode('', $items)
            .'</div>';
    }

    /** @return array<int, array<string, mixed>> */
    private static function items(array $config): array
    {
        if (is_array($config['items'] ?? null)) {
            return array_values(array_filter($config['items'], static fn (mixed $item): bool => is_array($item)));
        }

        $keys = $config['media_keys'] ?? [];
        if (is_string($keys)) {
            $keys = [$keys];
        }

        return array_values(array_map(
            static fn (mixed $key): array => ['media_key' => (string) $key],
            array_filter(is_array($keys) ? $keys : [], static fn (mixed $key): bool => is_string($key) && $key !== ''),
        ));
    }

    private static function mediaLabel(mixed $key): ?string
    {
        if (! is_string($key) || $key === '') {
            return null;
        }

        return CentralMediaFile::query()->where('key', $key)->value('original_name') ?: 'Gambar galeri';
    }

    /** @return array{items: array<int, array<string, mixed>>} */
    private static function formData(mixed $config): array
    {
        if (! is_array($config)) {
            return ['items' => []];
        }

        return ['items' => static::items($config)];
    }
}
