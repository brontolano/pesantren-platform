<?php

namespace App\Filament\RichContent;

use App\Support\CentralEmbed;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

/** Insert an approved YouTube or Google Maps embed in a central article. */
class CentralEmbedBlock extends RichContentCustomBlock
{
    public static function getId(): string
    {
        return 'central_embed';
    }

    public static function getLabel(): string
    {
        return 'Embed';
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action
            ->modalDescription('Gunakan URL embed YouTube atau Google Maps yang disetujui. URL lain ditampilkan sebagai tautan aman.')
            ->schema([
                Select::make('provider')
                    ->label('Penyedia')
                    ->options([
                        'youtube' => 'YouTube',
                        'google_maps' => 'Google Maps',
                    ])
                    ->required()
                    ->default('youtube'),
                TextInput::make('url')
                    ->label('URL Embed')
                    ->placeholder('https://www.youtube.com/watch?v=...')
                    ->url()
                    ->required()
                    ->maxLength(4096),
                Toggle::make('show_as_link')
                    ->label('Tampilkan sebagai tautan')
                    ->helperText('Gunakan ini bila pembaca perlu membuka sumber asli tanpa iframe.'),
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
        if (($config['show_as_link'] ?? false) === true) {
            return 'Embed (tautan)';
        }

        return CentralEmbed::toEmbedUrl($config['provider'] ?? null, $config['url'] ?? null) === null
            ? 'Embed (URL tidak didukung)'
            : 'Embed '.($config['provider'] === 'google_maps' ? 'Google Maps' : 'YouTube');
    }

    /** @param array<string, mixed> $config */
    private static function render(array $config): string
    {
        $provider = is_string($config['provider'] ?? null) ? $config['provider'] : null;
        $url = is_string($config['url'] ?? null) ? $config['url'] : null;

        return ($config['show_as_link'] ?? false) === true
            ? CentralEmbed::toLinkHtml($url)
            : CentralEmbed::toIframeHtml($provider, $url);
    }
}
