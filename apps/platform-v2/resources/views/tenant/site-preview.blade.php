<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow"><meta name="description" content="Pratinjau privat situs {{ $profile['public_name'] ?? $organization->name }}">
    <title>Pratinjau · {{ $profile['public_name'] ?? $organization->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('tenant.partials.public-site-styles')
</head>
<body class="site-body">
    <div class="preview-bar"><div><strong>Pratinjau draf</strong><span>Hanya terlihat oleh Anda · berakhir {{ \Illuminate\Support\Carbon::createFromTimestamp($expiresAt)->format('H:i') }} WIB</span></div><div><a class="pu-button pu-button--secondary" href="{{ route('tenant.site.edit') }}">Kembali mengedit</a></div></div>
    @php($logoUrl = !empty($profile['logo_path']) ? route('tenant.site.logo', $token) : null)
    @include('tenant.partials.public-profile', ['organization' => $organization, 'profile' => $profile, 'logoUrl' => $logoUrl])
    <section class="publish-panel" aria-labelledby="publish-heading"><div class="publish-panel__inner"><div><h2 id="publish-heading">Ringkasan perubahan</h2>@if($changedFields)<ul>@foreach($changedFields as $field)<li>{{ $field }}</li>@endforeach</ul>@else<p>Tidak ada perubahan dari versi yang sedang diterbitkan.</p>@endif</div><form method="post" action="{{ route('tenant.site.publish', $token) }}">@csrf<label><input type="checkbox" name="confirmation" value="1" required> Saya sudah meninjau dan setuju menerbitkan informasi publik ini.</label><button type="submit" class="pu-button pu-button--primary">Terbitkan situs</button></form></div></section>
</body>
</html>
