<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($page['description'] ?: $page['body']), 160) }}">
    <meta name="theme-color" content="#123c35"><link rel="canonical" href="{{ $pageUrl }}">
    <meta property="og:type" content="article"><meta property="og:locale" content="id_ID"><meta property="og:site_name" content="Pesantren.online">
    <meta property="og:title" content="{{ $page['title'] }} · {{ $profile['public_name'] ?? $organization->name }}"><meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($page['description'] ?: $page['body']), 160) }}"><meta property="og:url" content="{{ $pageUrl }}">
    @if($logoUrl)<meta property="og:image" content="{{ $logoUrl }}">@endif
    <meta name="twitter:card" content="{{ $logoUrl ? 'summary_large_image' : 'summary' }}"><meta name="twitter:title" content="{{ $page['title'] }} · {{ $profile['public_name'] ?? $organization->name }}"><meta name="twitter:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($page['description'] ?: $page['body']), 160) }}">
    <title>{{ $page['title'] }} · {{ $profile['public_name'] ?? $organization->name }}</title>
    @include('tenant.partials.public-site-styles')
</head>
<body class="site-body">
    @include('tenant.partials.public-profile', ['organization' => $organization, 'profile' => $profile, 'logoUrl' => $logoUrl, 'pages' => $pages, 'customPublicDomain' => $customPublicDomain ?? false])
    <section class="site-page-wrap"><article class="site-page-content"><a class="site-back-link" href="{{ $siteUrl }}">← Profil pesantren</a><p class="site-kicker">{{ $profile['public_name'] ?? $organization->name }}</p><h1>{{ $page['title'] }}</h1>@if($page['description'])<p class="site-page-description">{{ $page['description'] }}</p>@endif<div class="site-page-body">{{ $page['body'] }}</div></article></section>
</body>
</html>
