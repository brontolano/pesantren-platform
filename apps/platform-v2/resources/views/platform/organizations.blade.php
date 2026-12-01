@extends('layouts.app')
@section('title', 'Pesantren')

@section('content')
@php($domainVerification = session('domain_verification', []))
<x-pesantren-ui::page-header title="Pesantren" description="Kelola lembaga dan domain, lalu pantau status layanan serta kesehatan website.">
    @if(auth('platform')->user()->hasPlatformPermission('organizations.manage'))
        <x-slot:actions>@if($onboardingEnabled)<a class="pu-button pu-button--primary" href="{{ route('platform.organizations.index') }}#add-pesantren"><x-pesantren-ui::icon name="plus" size="sm" />Tambah Pesantren</a>@else<span class="pu-button pu-button--secondary" aria-disabled="true">Penerimaan dihentikan</span>@endif</x-slot:actions>
    @endif
</x-pesantren-ui::page-header>

@if(! $onboardingEnabled)
    <x-pesantren-ui::status title="Penerimaan pesantren baru dihentikan sementara" tone="warning">Pemilik atau tim produk dapat membuka penerimaan kembali dari konfigurasi sistem.</x-pesantren-ui::status>
@elseif(auth('platform')->user()->hasPlatformPermission('organizations.manage'))
<details class="organization-create" id="add-pesantren" @if($errors->any()) open @endif>
    <summary class="pu-button pu-button--secondary"><x-pesantren-ui::icon name="plus" size="sm" />Formulir pesantren baru</summary>
    <x-pesantren-ui::card class="organization-create__card" aria-labelledby="create-title">
        <x-slot:header><div><h2 id="create-title">Tambah pesantren</h2><p class="field-hint">Isi identitas, domain, dan email admin pertama untuk menyimpan draf.</p></div></x-slot:header>
        <ol class="workflow" aria-label="Langkah penyiapan pesantren">
            <li class="workflow-step" data-wizard-indicator="1"><span class="workflow-index">1</span><span><span class="workflow-title">Identitas</span><br><span class="workflow-caption">Nama dan jenis</span></span></li>
            <li class="workflow-step" data-wizard-indicator="2"><span class="workflow-index">2</span><span><span class="workflow-title">Domain</span><br><span class="workflow-caption">Alamat kanonis</span></span></li>
            <li class="workflow-step" data-wizard-indicator="3"><span class="workflow-index">3</span><span><span class="workflow-title">Admin pertama</span><br><span class="workflow-caption">Email undangan</span></span></li>
            <li class="workflow-step" data-wizard-indicator="4"><span class="workflow-index">4</span><span><span class="workflow-title">Tinjau</span><br><span class="workflow-caption">Simpan sebagai draf</span></span></li>
        </ol>
        <form method="post" action="{{ route('platform.organizations.store') }}" data-onboarding-wizard data-error-step="{{ ($errors->has('canonical_domain') || $errors->has('public_domain')) ? 2 : ($errors->has('first_admin_email') ? 3 : 1) }}" novalidate>
            @csrf
            <section data-wizard-panel="1" aria-labelledby="wizard-identity-title" tabindex="-1"><h3 id="wizard-identity-title">Identitas pesantren</h3><div class="form-grid">
                <div class="pu-field"><label class="pu-field__label" for="name">Nama publik pesantren <span class="pu-field__required">(wajib)</span></label><input class="pu-input" id="name" name="name" required maxlength="160" value="{{ old('name') }}" autocomplete="organization"><p class="pu-field__hint">Nama yang digunakan untuk identitas platform, misalnya Pondok Pesantren Demo Sejahtera.</p></div>
                <div class="pu-field"><label class="pu-field__label" for="official_name">Nama resmi lembaga <span class="field-hint">(opsional)</span></label><input class="pu-input" id="official_name" name="official_name" maxlength="160" value="{{ old('official_name') }}" autocomplete="organization-title"></div>
                <div class="pu-field"><label class="pu-field__label" for="organization_type">Jenis organisasi <span class="pu-field__required">(wajib)</span></label><select class="pu-input" id="organization_type" name="organization_type" required><option value="">Pilih jenis</option>@foreach(['pesantren'=>'Pesantren','yayasan'=>'Yayasan','organisasi_islam'=>'Organisasi Islam','majelis_taklim'=>'Majelis taklim'] as $key=>$label)<option value="{{ $key }}" @selected(old('organization_type')===$key)>{{ $label }}</option>@endforeach</select></div>
                <div class="pu-field"><label class="pu-field__label" for="contact_name">Nama penanggung jawab kontak <span class="field-hint">(opsional)</span></label><input class="pu-input" id="contact_name" name="contact_name" maxlength="120" value="{{ old('contact_name') }}" autocomplete="name"></div>
                <div class="pu-field"><label class="pu-field__label" for="contact_email">Email kontak utama <span class="field-hint">(opsional)</span></label><input class="pu-input" id="contact_email" name="contact_email" type="email" maxlength="190" value="{{ old('contact_email') }}" autocomplete="email"></div>
                <div class="pu-field"><label class="pu-field__label" for="contact_phone">Nomor kontak utama <span class="field-hint">(opsional)</span></label><input class="pu-input" id="contact_phone" name="contact_phone" type="tel" maxlength="32" value="{{ old('contact_phone') }}" autocomplete="tel"><p class="pu-field__hint">Gunakan angka dan kode negara bila ada, misalnya +62 812-3456-7890.</p></div>
                <div class="pu-field pu-field--wide"><label class="pu-field__label" for="primary_address">Alamat lokasi utama <span class="field-hint">(opsional)</span></label><textarea class="pu-input" id="primary_address" name="primary_address" rows="3" maxlength="500" autocomplete="street-address">{{ old('primary_address') }}</textarea><p class="pu-field__hint">Untuk korespondensi internal platform. Alamat ini tidak otomatis ditampilkan pada situs publik.</p></div>
            </div></section>
            <section data-wizard-panel="2" aria-labelledby="wizard-domain-title" tabindex="-1"><h3 id="wizard-domain-title">Domain pesantren</h3><div class="form-grid">
                <div class="pu-field"><label class="pu-field__label" for="canonical_domain">Domain login <span class="pu-field__required">(wajib)</span></label><input class="pu-input" id="canonical_domain" name="canonical_domain" required maxlength="253" placeholder="akun.pesantren.id" value="{{ old('canonical_domain') }}" autocomplete="url"><p class="pu-field__hint">Digunakan admin pesantren untuk login dan ruang kerja. Tulis nama domain saja, tanpa https:// atau path.</p></div>
                <div class="pu-field"><label class="pu-field__label" for="public_domain">Domain situs publik <span class="field-hint">(opsional)</span></label><input class="pu-input" id="public_domain" name="public_domain" maxlength="253" placeholder="www.pesantren.id" value="{{ old('public_domain') }}" autocomplete="url"><p class="pu-field__hint">Digunakan pengunjung untuk melihat situs pesantren. Domain ini tidak menerima login.</p></div>
            </div></section>
            <section data-wizard-panel="3" aria-labelledby="wizard-admin-title" tabindex="-1"><h3 id="wizard-admin-title">Admin pertama</h3><div class="form-grid">
                <div class="pu-field"><label class="pu-field__label" for="first_admin_email">Email admin pertama <span class="pu-field__required">(wajib)</span></label><input class="pu-input" id="first_admin_email" name="first_admin_email" type="email" required maxlength="190" value="{{ old('first_admin_email') }}" autocomplete="email"><p class="pu-field__hint">Undangan sekali pakai dikirim melalui mail sink lokal.</p></div>
            </div></section>
            <section data-wizard-panel="4" aria-labelledby="wizard-review-title" tabindex="-1"><h3 id="wizard-review-title">Tinjau draf</h3><dl class="wizard-review"><dt>Nama publik</dt><dd data-review="name">{{ old('name', 'Belum diisi') }}</dd><dt>Nama resmi</dt><dd data-review="official_name">{{ old('official_name', 'Tidak diisi') }}</dd><dt>Jenis</dt><dd data-review="organization_type">{{ old('organization_type', 'Belum dipilih') }}</dd><dt>Nama penanggung jawab</dt><dd data-review="contact_name">{{ old('contact_name', 'Tidak diisi') }}</dd><dt>Email kontak</dt><dd data-review="contact_email">{{ old('contact_email', 'Tidak diisi') }}</dd><dt>Nomor kontak</dt><dd data-review="contact_phone">{{ old('contact_phone', 'Tidak diisi') }}</dd><dt>Alamat lokasi utama</dt><dd data-review="primary_address">{{ old('primary_address', 'Tidak diisi') }}</dd><dt>Domain login</dt><dd data-review="canonical_domain">{{ old('canonical_domain', 'Belum diisi') }}</dd><dt>Domain situs publik</dt><dd data-review="public_domain">{{ old('public_domain', 'Tidak diisi') }}</dd><dt>Email admin</dt><dd data-review="first_admin_email">{{ old('first_admin_email', 'Belum diisi') }}</dd></dl></section>
            <div class="wizard-navigation"><x-pesantren-ui::button type="button" variant="secondary" size="sm" data-wizard-previous hidden>Kembali</x-pesantren-ui::button><span></span><x-pesantren-ui::button type="button" size="sm" data-wizard-next>Lanjut</x-pesantren-ui::button><x-pesantren-ui::button type="submit" data-wizard-submit hidden>Simpan draf</x-pesantren-ui::button></div>
        </form>
    </x-pesantren-ui::card>
</details>
@endif

<x-pesantren-ui::card class="panel-space organization-list" aria-labelledby="list-title">
    <x-slot:header>
        <div class="dashboard-section-heading"><div><h2 id="list-title">Daftar Pesantren</h2><p class="field-hint">{{ number_format($organizations->total(), 0, ',', '.') }} pesantren terdaftar.</p></div></div>
        <form class="toolbar organization-filters" method="get" action="{{ route('platform.organizations.index') }}">
            <div class="field organization-filters__search"><label for="q">Cari pesantren</label><input class="pu-input" id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nama atau domain" autocomplete="off"></div>
            <div class="field organization-filters__state"><label for="service_state">Status layanan</label><select class="pu-input" id="service_state" name="service_state"><option value="">Semua status</option><option value="active" @selected(($filters['service_state'] ?? '') === 'active')>Aktif</option><option value="inactive" @selected(($filters['service_state'] ?? '') === 'inactive')>Nonaktif</option><option value="suspended" @selected(($filters['service_state'] ?? '') === 'suspended')>Ditangguhkan</option></select></div>
            <div class="field organization-filters__setup"><label for="setup_state">Status penyiapan</label><select class="pu-input" id="setup_state" name="setup_state"><option value="">Semua status</option><option value="draft" @selected(($filters['setup_state'] ?? '') === 'draft')>Draf</option><option value="pending" @selected(($filters['setup_state'] ?? '') === 'pending')>Menunggu</option><option value="running" @selected(($filters['setup_state'] ?? '') === 'running')>Sedang disiapkan</option><option value="ready" @selected(($filters['setup_state'] ?? '') === 'ready')>Siap</option><option value="failed" @selected(($filters['setup_state'] ?? '') === 'failed')>Perlu ditinjau</option></select></div>
            <div class="field organization-filters__module"><label for="module_id">Layanan</label><select class="pu-input" id="module_id" name="module_id"><option value="">Semua layanan</option>@foreach($modules as $module)<option value="{{ $module->id }}" @selected((string) ($filters['module_id'] ?? '') === (string) $module->id)>{{ $module->name }}</option>@endforeach</select></div>
            <div class="field organization-filters__domain"><label for="domain_status">Verifikasi domain</label><select class="pu-input" id="domain_status" name="domain_status"><option value="">Semua status</option><option value="unverified" @selected(($filters['domain_status'] ?? '') === 'unverified')>Belum diverifikasi</option><option value="verified" @selected(($filters['domain_status'] ?? '') === 'verified')>Terverifikasi</option><option value="missing" @selected(($filters['domain_status'] ?? '') === 'missing')>Belum tercatat</option></select></div>
            <div class="field organization-filters__domain"><label for="website_health">Kesehatan situs</label><select class="pu-input" id="website_health" name="website_health"><option value="">Semua status</option><option value="healthy" @selected(($filters['website_health'] ?? '') === 'healthy')>Sehat</option><option value="degraded" @selected(($filters['website_health'] ?? '') === 'degraded')>Dialihkan</option><option value="failed" @selected(($filters['website_health'] ?? '') === 'failed')>Bermasalah</option><option value="not_checked" @selected(($filters['website_health'] ?? '') === 'not_checked')>Belum diperiksa</option></select></div>
            <x-pesantren-ui::button type="submit" variant="secondary"><x-pesantren-ui::icon name="search" size="sm" />Terapkan</x-pesantren-ui::button>
            @if(!empty($filters))<a class="pu-button pu-button--quiet" href="{{ route('platform.organizations.index') }}">Atur ulang</a>@endif
        </form>
    </x-slot:header>

    @if($organizations->isEmpty())
        <x-pesantren-ui::empty-state :title="empty($filters) ? 'Belum ada pesantren' : 'Tidak ada pesantren yang cocok'" :description="empty($filters) ? 'Pesantren terdaftar akan muncul di daftar ini.' : 'Coba ubah atau hapus filter untuk melihat hasil lain.'" icon="mosque">
            @if($onboardingEnabled && auth('platform')->user()->hasPlatformPermission('organizations.manage'))
                <x-slot:action><a class="pu-button pu-button--primary" href="{{ route('platform.organizations.index') }}#add-pesantren">Tambah pesantren</a></x-slot:action>
            @endif
        </x-pesantren-ui::empty-state>
    @else
        <x-pesantren-ui::data-table label="Daftar Pesantren">
            <x-slot:desktop>
                <table>
                    <caption class="pu-sr-only">Pesantren terdaftar, status layanan, domain, kesehatan situs, dan layanan aktif</caption>
                    <thead><tr><th scope="col">No.</th><th scope="col">Pesantren</th><th scope="col">Domain</th><th scope="col">Status layanan</th><th scope="col">Kesehatan situs</th><th scope="col">Layanan aktif</th><th scope="col">Aksi</th></tr></thead>
                    <tbody>
                        @foreach($organizations as $organization)
                            <tr>
                                <td>{{ $organizations->firstItem() + $loop->index }}</td>
                                <td><div class="organization-row-name"><span class="organization-row-icon"><x-pesantren-ui::icon name="mosque" size="sm" /></span><div><strong>{{ $organization->name }}</strong><span>{{ ucfirst(str_replace('_', ' ', $organization->organization_type)) }}</span></div></div></td>
                                <td><div class="organization-domain-list"><span class="organization-domain">Login · {{ $organization->canonical_domain }}</span><span class="organization-domain-status">{{ $organization->has_verified_canonical_domain ? 'Terverifikasi' : 'Belum diverifikasi' }}</span>@foreach($organization->domains->where('purpose', 'public') as $publicDomain)<span class="organization-domain">Situs publik · {{ $publicDomain->domain }}</span><span class="organization-domain-status">{{ $publicDomain->verified_at ? 'Terverifikasi' : 'Belum diverifikasi' }}</span>@endforeach</div></td>
                                <td><div class="organization-status-stack"><x-pesantren-ui::badge :tone="$organization->service_state==='active'?'success':($organization->service_state==='suspended'?'danger':'neutral')">{{ ['inactive'=>'Nonaktif','active'=>'Aktif','suspended'=>'Ditangguhkan'][$organization->service_state] ?? $organization->service_state }}</x-pesantren-ui::badge><span>{{ ['draft'=>'Draf','pending'=>'Menunggu','running'=>'Disiapkan','ready'=>'Siap','failed'=>'Perlu ditinjau'][$organization->setup_state] ?? $organization->setup_state }}</span></div></td>
                                <td><div class="organization-domain-list">@forelse($organization->domains->where('purpose', 'public') as $publicDomain)@php($siteCheck = $publicDomain->latestWebsiteCheck)<span>{{ $publicDomain->domain }}</span>@if($publicDomain->verified_at)<x-pesantren-ui::badge :tone="['healthy'=>'success','degraded'=>'warning','failed'=>'danger'][$siteCheck?->state ?? ''] ?? 'neutral'">{{ ['healthy'=>'Sehat','degraded'=>'Dialihkan','failed'=>'Bermasalah'][$siteCheck?->state ?? ''] ?? 'Belum diperiksa' }}</x-pesantren-ui::badge>@if($siteCheck)<small class="organization-domain-status">Diperiksa {{ $siteCheck->checked_at->timezone('Asia/Jakarta')->format('d M H:i') }}</small>@endif @else<small class="organization-domain-status">Verifikasi domain untuk memantau</small>@endif @empty <span class="organization-domain-status">Belum ada domain publik</span> @endforelse</div></td>
                                <td>{{ number_format($organization->enabled_modules_count, 0, ',', '.') }}</td>
                                <td><div class="actions">@include('platform.partials.organization-actions', ['organization' => $organization])</div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-slot:desktop>
            <x-slot:mobile>
                <ul class="pu-data-table__mobile-list">
                    @foreach($organizations as $organization)
                        <li class="pu-data-table__mobile-card organization-mobile-card">
                            <div class="organization-mobile-card__head"><span class="organization-row-icon"><x-pesantren-ui::icon name="mosque" size="sm" /></span><div><strong>{{ $organization->name }}</strong><span>Login · {{ $organization->canonical_domain }}</span><small class="organization-domain-status">{{ $organization->has_verified_canonical_domain ? 'Login terverifikasi' : 'Login belum diverifikasi' }}</small>@foreach($organization->domains->where('purpose', 'public') as $publicDomain)<span>Situs publik · {{ $publicDomain->domain }}</span><small class="organization-domain-status">{{ $publicDomain->verified_at ? 'Domain publik terverifikasi' : 'Domain publik belum diverifikasi' }}</small>@endforeach</div><x-pesantren-ui::badge :tone="$organization->service_state==='active'?'success':($organization->service_state==='suspended'?'danger':'neutral')">{{ ['inactive'=>'Nonaktif','active'=>'Aktif','suspended'=>'Ditangguhkan'][$organization->service_state] ?? $organization->service_state }}</x-pesantren-ui::badge></div>
                            <dl><dt>Penyiapan</dt><dd>{{ ['draft'=>'Draf','pending'=>'Menunggu','running'=>'Disiapkan','ready'=>'Siap','failed'=>'Perlu ditinjau'][$organization->setup_state] ?? $organization->setup_state }}</dd><dt>Layanan aktif</dt><dd>{{ number_format($organization->enabled_modules_count, 0, ',', '.') }}</dd><dt>Kesehatan situs</dt><dd>@forelse($organization->domains->where('purpose', 'public') as $publicDomain)@php($siteCheck = $publicDomain->latestWebsiteCheck){{ $publicDomain->domain }} · {{ ['healthy'=>'Sehat','degraded'=>'Dialihkan','failed'=>'Bermasalah'][$siteCheck?->state ?? ''] ?? ($publicDomain->verified_at ? 'Belum diperiksa' : 'Belum terverifikasi') }}@if($siteCheck) · {{ $siteCheck->checked_at->timezone('Asia/Jakarta')->format('d M H:i') }}@endif<br>@empty <span>Belum ada domain publik</span> @endforelse</dd></dl>
                            <div class="pu-data-table__mobile-actions">@include('platform.partials.organization-actions', ['organization' => $organization])</div>
                        </li>
                    @endforeach
                </ul>
            </x-slot:mobile>
        </x-pesantren-ui::data-table>
        <div class="pagination"><span>Halaman {{ $organizations->currentPage() }} dari {{ max(1, $organizations->lastPage()) }}</span><div class="pagination-links">{{ $organizations->links() }}</div></div>
    @endif
</x-pesantren-ui::card>
@endsection

