<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow"><meta name="description" content="Pratinjau privat {{ $snapshot['title'] }}">
    <title>Pratinjau halaman · {{ $snapshot['title'] }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('tenant.partials.public-site-styles')
</head>
<body class="site-body">
    <div class="preview-bar"><div><strong>Pratinjau draf halaman</strong><span>Hanya terlihat oleh Anda · berakhir {{ \Illuminate\Support\Carbon::createFromTimestamp($expiresAt)->format('H:i') }} WIB</span></div><div><a class="pu-button pu-button--secondary" href="{{ route('tenant.site-pages.edit', $page->getKey()) }}">Kembali mengedit</a></div></div>
    @include('tenant.partials.public-profile', ['organization' => $organization, 'profile' => $profile, 'logoUrl' => !empty($profile['logo_path']) ? route('tenant.sites.logo', $organization->slug) : null, 'pages' => []])
    <section class="site-page-wrap"><article class="site-page-content"><p class="site-kicker">{{ $organization->name }}</p><h1>{{ $snapshot['title'] }}</h1>@if($snapshot['description'])<p class="site-page-description">{{ $snapshot['description'] }}</p>@endif<div class="site-page-body">{{ $snapshot['body'] }}</div></article></section>
    <section class="publish-panel" aria-labelledby="publish-heading"><div class="publish-panel__inner"><div><h2 id="publish-heading">Ringkasan perubahan</h2><ul>@foreach($changedFields as $field)<li>{{ $field }}</li>@endforeach</ul></div><form method="post" action="{{ route('tenant.site-pages.publish', [$page->getKey(), $token]) }}">@csrf<label><input type="checkbox" name="confirmation" value="1" required> Saya sudah meninjau dan setuju menerbitkan halaman ini.</label><button type="submit" class="pu-button pu-button--primary">Terbitkan halaman</button></form></div></section>
</body>
</html>
