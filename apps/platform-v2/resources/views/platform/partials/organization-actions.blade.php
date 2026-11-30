@if(auth('platform')->user()->hasPlatformPermission('organizations.manage'))
    <a class="pu-button pu-button--secondary pu-button--sm" href="{{ route('platform.organizations.identity.edit', $organization) }}">Kelola identitas</a>
    <a class="pu-button pu-button--secondary pu-button--sm" href="{{ route('platform.organizations.address.edit', $organization) }}">Kelola alamat</a>
@endif
@if(auth('platform')->user()->hasPlatformPermission('organizations.manage'))
    @foreach($organization->domains as $tenantDomain)
        @if(! $tenantDomain->verified_at)
            <form method="post" action="{{ route('platform.organizations.domain.challenge',$organization) }}">@csrf<input type="hidden" name="domain_id" value="{{ $tenantDomain->id }}"><x-pesantren-ui::button type="submit" size="sm" variant="secondary">Buat TXT {{ $tenantDomain->purpose === 'public' ? 'situs publik' : 'login' }}</x-pesantren-ui::button></form>
        @endif
        @if(($domainVerification['organization_id'] ?? null) === $organization->id && ($domainVerification['domain_id'] ?? null) === $tenantDomain->id)
            <details class="domain-verification-details" open>
                <summary>Verifikasi {{ $tenantDomain->purpose === 'public' ? 'situs publik' : 'login' }}</summary>
                <p>Tambahkan TXT untuk {{ $tenantDomain->domain }}. Tantangan berlaku sampai {{ $domainVerification['expires_at'] }}.</p>
                <dl><dt>Nama/Host</dt><dd><code>{{ $domainVerification['host'] }}</code></dd><dt>Nilai</dt><dd><code>{{ $domainVerification['value'] }}</code></dd></dl>
                <form method="post" action="{{ route('platform.organizations.domain.verify',$organization) }}">@csrf<input type="hidden" name="domain_id" value="{{ $tenantDomain->id }}"><input type="hidden" name="verification_token" value="{{ substr($domainVerification['value'], strlen('pesantren-online-verification=')) }}"><x-pesantren-ui::button type="submit" size="sm">Periksa DNS</x-pesantren-ui::button></form>
            </details>
        @endif
    @endforeach
@endif
@if(auth('platform')->user()->hasPlatformPermission('organizations.manage') && in_array($organization->setup_state,['draft','failed','pending','running'],true))
    @if($organization->has_verified_canonical_domain)<form method="post" action="{{ route('platform.organizations.setup',$organization) }}">@csrf<x-pesantren-ui::button type="submit" size="sm">{{ $organization->setup_state==='failed'?'Lanjutkan setup':'Siapkan tenant' }}</x-pesantren-ui::button></form>@endif
@endif
@if($organization->setup_state==='ready')
    @if(auth('platform')->user()->hasPlatformPermission('organizations.modules.manage') || auth('platform')->user()->hasPlatformPermission('modules.view'))<a class="pu-button pu-button--secondary pu-button--sm" href="{{ route('platform.organizations.modules',$organization) }}">Lihat modul</a>@endif
    @if(auth('platform')->user()->hasPlatformPermission('organizations.manage'))
        <form method="post" action="{{ route('platform.organizations.check',$organization) }}">@csrf<x-pesantren-ui::button type="submit" variant="secondary" size="sm">Cek teknis</x-pesantren-ui::button></form>
        <form method="post" action="{{ route('platform.organizations.service-state',$organization) }}">@csrf<select class="pu-input" aria-label="Status layanan {{ $organization->name }}" name="service_state" onchange="this.form.submit()">@foreach(['inactive'=>'Nonaktif','active'=>'Aktif','suspended'=>'Ditangguhkan'] as $key=>$label)<option value="{{ $key }}" @selected($organization->service_state===$key)>{{ $label }}</option>@endforeach</select><noscript><x-pesantren-ui::button type="submit" variant="secondary" size="sm">Simpan status</x-pesantren-ui::button></noscript></form>
    @endif
@endif
