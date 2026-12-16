@php
    $structuredPageName = (string) ($name ?? 'pesantren.online');
    $structuredPageDescription = (string) ($description ?? 'pesantren.online membantu pesantren dan lembaga Islam serta sosial menata pekerjaan dan mengembangkan layanan digital.');
    $structuredPageUrl = (string) ($url ?? url()->current());
    $structuredSiteUrl = url('/');
    $structuredOrganizationId = $structuredSiteUrl.'#organization';
    $structuredWebsiteId = $structuredSiteUrl.'#website';
    $structuredData = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                '@id' => $structuredOrganizationId,
                'name' => 'pesantren.online',
                'url' => $structuredSiteUrl,
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => asset('assets/brand/pesantren-online-logo-primary.png'),
                ],
            ],
            [
                '@type' => 'WebSite',
                '@id' => $structuredWebsiteId,
                'url' => $structuredSiteUrl,
                'name' => 'pesantren.online',
                'publisher' => ['@id' => $structuredOrganizationId],
            ],
            [
                '@type' => 'WebPage',
                '@id' => $structuredPageUrl.'#webpage',
                'url' => $structuredPageUrl,
                'name' => $structuredPageName,
                'description' => $structuredPageDescription,
                'isPartOf' => ['@id' => $structuredWebsiteId],
                'publisher' => ['@id' => $structuredOrganizationId],
            ],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
