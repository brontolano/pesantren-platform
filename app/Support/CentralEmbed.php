<?php

namespace App\Support;

use Modules\CMS\Support\VideoEmbed;

/** Build safe embeds for the central Blog editor. */
final class CentralEmbed
{
    public const UNSUPPORTED_MESSAGE = 'Embed tidak didukung';

    /**
     * @param string|null $provider youtube or google_maps
     */
    public static function toEmbedUrl(?string $provider, ?string $url): ?string
    {
        $provider = strtolower(trim((string) $provider));

        return match ($provider) {
            'youtube' => self::youtubeEmbedUrl($url),
            'google_maps' => self::googleMapsEmbedUrl($url),
            default => null,
        };
    }

    public static function toIframeHtml(?string $provider, ?string $url): string
    {
        $embedUrl = self::toEmbedUrl($provider, $url);
        $fallbackLink = self::safeExternalLinkHtml($url);

        if ($embedUrl === null) {
            return '<div class="central-embed central-embed--unsupported" style="padding:0.75rem 1rem;'
                .'border:1px dashed #cbd5e1;border-radius:0.5rem;color:#64748b;font-size:0.875rem;">'
                .e(self::UNSUPPORTED_MESSAGE)
                .'</div>'.$fallbackLink;
        }

        $title = strtolower(trim((string) $provider)) === 'google_maps'
            ? 'Peta Google Maps'
            : 'Embed YouTube';

        return '<div class="central-embed" style="position:relative;width:100%;aspect-ratio:16/9;'
            .'margin:1rem 0;overflow:hidden;border-radius:0.5rem;background:#eef2ef;">'
            .'<iframe src="'.e($embedUrl).'" '
            .'style="position:absolute;inset:0;width:100%;height:100%;border:0;" '
            .'title="'.e($title).'" loading="lazy" '
            .'allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" '
            .'allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>'
            .'</div>'.$fallbackLink;
    }

    public static function toLinkHtml(?string $url): string
    {
        return self::safeExternalLinkHtml($url, true);
    }

    private static function youtubeEmbedUrl(?string $url): ?string
    {
        $id = VideoEmbed::youtubeId($url);

        return $id === null ? null : 'https://www.youtube-nocookie.com/embed/'.$id;
    }

    private static function googleMapsEmbedUrl(?string $url): ?string
    {
        $url = trim((string) $url);

        if ($url === '' || str_contains($url, "\r") || str_contains($url, "\n") || strlen($url) > 4096) {
            return null;
        }

        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $normalizedHost = preg_replace('/^www\./', '', $host) ?: $host;
        $path = rtrim((string) ($parts['path'] ?? ''), '/');
        $query = (string) ($parts['query'] ?? '');

        if ($scheme !== 'https' || $query === '') {
            return null;
        }

        $queryParams = [];
        parse_str($query, $queryParams);
        $output = $queryParams['output'] ?? null;
        $isGoogleEmbed = $normalizedHost === 'google.com' && $path === '/maps/embed';
        $isLegacyMapsEmbed = $normalizedHost === 'maps.google.com'
            && $path === '/maps'
            && is_string($output)
            && strtolower($output) === 'embed';

        if (! $isGoogleEmbed && ! $isLegacyMapsEmbed) {
            return null;
        }

        $canonicalHost = $isGoogleEmbed ? 'www.google.com' : 'maps.google.com';

        return 'https://'.$canonicalHost.$path.'?'.$query;
    }

    private static function safeExternalLinkHtml(?string $url, bool $showUrl = false): string
    {
        $url = trim((string) $url);
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL) || ! in_array($scheme, ['http', 'https'], true)) {
            return '';
        }

        $label = $showUrl ? e($url) : 'Buka embed di penyedia';

        return '<p class="central-embed central-embed--link">'
            .'<a href="'.e($url).'" target="_blank" rel="noopener noreferrer">'
            .$label
            .'</a></p>';
    }
}
