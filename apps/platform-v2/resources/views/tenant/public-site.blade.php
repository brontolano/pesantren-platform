<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($profile['description'] ?? 'Profil resmi '.$organization->name), 160) }}">
    <meta name="theme-color" content="#123c35"><link rel="canonical" href="{{ $siteUrl }}">
    <meta property="og:type" content="website"><meta property="og:locale" content="id_ID"><meta property="og:site_name" content="Pesantren.online">
    <meta property="og:title" content="{{ $profile['public_name'] ?? $organization->name }} · Pesantren.online"><meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($profile['description'] ?? 'Profil resmi '.$organization->name), 160) }}"><meta property="og:url" content="{{ $siteUrl }}">
    @if($logoUrl)<meta property="og:image" content="{{ $logoUrl }}">@endif
    <meta name="twitter:card" content="{{ $logoUrl ? 'summary_large_image' : 'summary' }}"><meta name="twitter:title" content="{{ $profile['public_name'] ?? $organization->name }} · Pesantren.online"><meta name="twitter:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($profile['description'] ?? 'Profil resmi '.$organization->name), 160) }}">
    <title>{{ $profile['public_name'] ?? $organization->name }} · Pesantren.online</title>
    @include('tenant.partials.public-site-styles')
</head>
<body class="site-body">
    @include('tenant.partials.public-profile', ['organization' => $organization, 'profile' => $profile, 'logoUrl' => $logoUrl, 'customPublicDomain' => $customPublicDomain ?? false])
</body>
</html>
