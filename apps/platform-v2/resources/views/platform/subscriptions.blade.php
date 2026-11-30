@extends('layouts.app')
@section('title', 'Tagihan donasi platform')

@section('content')
<x-pesantren-ui::page-header title="Tagihan donasi platform" description="Kelola permintaan dukungan sukarela untuk keberlanjutan layanan Pesantren.online." />

<x-pesantren-ui::status title="Donasi tidak wajib" tone="info">Tidak ada kewajiban berlangganan. Pesantren tetap dapat memakai layanan tanpa membayar permintaan donasi. Transfer dicocokkan dan dikonfirmasi manual oleh tim.</x-pesantren-ui::status>

<section class="dashboard-metrics" aria-label="Ringkasan dukungan platform">
    <x-pesantren-ui::metric-card label="Rekening aktif" :value="number_format($bankAccounts->where('is_active', true)->count(), 0, ',', '.')" description="Tujuan transfer yang ditampilkan" icon="receipt" tone="green" />
    <x-pesantren-ui::metric-card label="Permintaan terbuka" :value="number_format($summary['pending'], 0, ',', '.')" description="Menunggu transfer atau verifikasi" icon="activity" tone="gold" />
    <x-pesantren-ui::metric-card label="Donasi dikonfirmasi" :value="number_format($summary['confirmed'], 0, ',', '.')" description="Konfirmasi manual tercatat" icon="check-circle" tone="mint" />
</section>

@if($canConfigureDonations)
<x-pesantren-ui::card aria-labelledby="donation-settings-title">
    <x-slot:header><div><h2 id="donation-settings-title">Jadwal permintaan sukarela</h2><p class="field-hint">Permintaan dibuat sekali dalam periode yang dijadwalkan dan muncul di ruang admin pesantren. Sistem tidak mengirim tagihan wajib atau membatasi akses.</p></div></x-slot:header>
    <form method="post" action="{{ route('platform.donations.settings') }}" class="form-grid">@csrf @method('PATCH')
        <div class="field"><label for="automatic_requests_enabled">Permintaan otomatis</label><select class="pu-input" id="automatic_requests_enabled" name="automatic_requests_enabled"><option value="0" @selected(! $settings->automatic_requests_enabled)>Mati</option><option value="1" @selected($settings->automatic_requests_enabled)>Aktif</option></select><span class="field-hint">Operator juga dapat membuat permintaan manual kapan saja.</span></div>
        <div class="field"><label for="cadence_months">Jarak periode</label><select class="pu-input" id="cadence_months" name="cadence_months"><option value="1" @selected($settings->cadence_months === 1)>Setiap bulan</option><option value="3" @selected($settings->cadence_months === 3)>Setiap 3 bulan</option><option value="6" @selected($settings->cadence_months === 6)>Setiap 6 bulan</option><option value="12" @selected($settings->cadence_months === 12)>Setiap tahun</option></select></div>
        <div class="field form-grid__wide"><label for="donation-message">Pesan pengantar (opsional)</label><textarea class="pu-input" id="donation-message" name="message" rows="3" maxlength="500">{{ old('message', $settings->message) }}</textarea></div>
        <div class="form-grid__wide"><x-pesantren-ui::button type="submit">Simpan pengaturan donasi</x-pesantren-ui::button></div>
    </form>
</x-pesantren-ui::card>

<x-pesantren-ui::card aria-labelledby="bank-account-title">
    <x-slot:header><div><h2 id="bank-account-title">Rekening bank Indonesia</h2><p class="field-hint">Informasi ini ditampilkan kepada admin pesantren. Logo hanya menerima PNG, JPG, atau WebP maksimal 1 MB.</p></div></x-slot:header>
    <form method="post" action="{{ route('platform.donations.banks.store') }}" enctype="multipart/form-data" class="form-grid donation-bank-form">@csrf
        <div class="field"><label for="bank_name">Nama bank</label><input class="pu-input" id="bank_name" name="bank_name" required maxlength="100" placeholder="Contoh: Bank Syariah Indonesia"></div>
        <div class="field"><label for="account_name">Nama pemilik rekening</label><input class="pu-input" id="account_name" name="account_name" required maxlength="150" placeholder="Sesuai buku rekening"></div>
        <div class="field"><label for="account_number">Nomor rekening</label><input class="pu-input" id="account_number" name="account_number" required inputmode="numeric" pattern="[0-9 -]+" maxlength="64"></div>
        <div class="field"><label for="logo">Logo bank (opsional)</label><input class="pu-input" id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp"></div>
        <div class="field form-grid__wide"><label for="instructions">Petunjuk transfer (opsional)</label><input class="pu-input" id="instructions" name="instructions" maxlength="300" placeholder="Contoh: cantumkan nama pesantren pada berita transfer"></div>
        <div class="field"><label for="sort_order">Urutan tampilan</label><input class="pu-input" id="sort_order" name="sort_order" type="number" min="0" max="999" value="0"></div>
        <div class="field form-grid__wide"><x-pesantren-ui::button type="submit">Tambahkan rekening</x-pesantren-ui::button></div>
    </form>
    @if($bankAccounts->isNotEmpty())
        <div class="donation-bank-list donation-bank-list--admin">
            @foreach($bankAccounts as $account)
                <details class="donation-bank-admin-card">
                    <summary><span><strong>{{ $account->bank_name }}</strong><small>{{ $account->account_name }} · {{ $account->is_active ? 'Ditampilkan' : 'Disembunyikan' }}</small></span><span class="field-hint">Ubah rekening</span></summary>
                    <form method="post" action="{{ route('platform.donations.banks.update', $account) }}" enctype="multipart/form-data" class="form-grid">@csrf @method('PUT')
                        <div class="field"><label for="bank_name_{{ $account->id }}">Nama bank</label><input class="pu-input" id="bank_name_{{ $account->id }}" name="bank_name" required maxlength="100" value="{{ $account->bank_name }}"></div>
                        <div class="field"><label for="account_name_{{ $account->id }}">Nama pemilik rekening</label><input class="pu-input" id="account_name_{{ $account->id }}" name="account_name" required maxlength="150" value="{{ $account->account_name }}"></div>
                        <div class="field"><label for="account_number_{{ $account->id }}">Nomor rekening</label><input class="pu-input" id="account_number_{{ $account->id }}" name="account_number" required inputmode="numeric" pattern="[0-9 -]+" maxlength="64" value="{{ $account->account_number }}"></div>
                        <div class="field"><label for="logo_{{ $account->id }}">Ganti logo (opsional)</label><input class="pu-input" id="logo_{{ $account->id }}" name="logo" type="file" accept="image/png,image/jpeg,image/webp"></div>
                        <div class="field form-grid__wide"><label for="instructions_{{ $account->id }}">Petunjuk transfer</label><input class="pu-input" id="instructions_{{ $account->id }}" name="instructions" maxlength="300" value="{{ $account->instructions }}"></div>
                        <div class="field"><label for="sort_order_{{ $account->id }}">Urutan tampilan</label><input class="pu-input" id="sort_order_{{ $account->id }}" name="sort_order" type="number" min="0" max="999" value="{{ $account->sort_order }}"></div>
                        <div class="field"><label for="active_{{ $account->id }}">Status rekening</label><select class="pu-input" id="active_{{ $account->id }}" name="is_active"><option value="1" @selected($account->is_active)>Ditampilkan</option><option value="0" @selected(! $account->is_active)>Disembunyikan</option></select></div>
                        <div class="field form-grid__wide"><x-pesantren-ui::button type="submit" variant="secondary">Simpan perubahan rekening</x-pesantren-ui::button></div>
                    </form>
                </details>
            @endforeach
        </div>
    @endif
</x-pesantren-ui::card>
@endif

@if($canManageDonations)
<x-pesantren-ui::card aria-labelledby="manual-donation-title">
    <x-slot:header><div><h2 id="manual-donation-title">Buat permintaan manual</h2><p class="field-hint">Nominal bersifat anjuran; kosongkan untuk dukungan bebas. Jangan membuat akses bergantung pada pembayaran.</p></div></x-slot:header>
    @if($bankAccounts->where('is_active', true)->isEmpty())<x-pesantren-ui::status title="Rekening donasi belum diatur" tone="warning">Pemilik platform perlu menambahkan setidaknya satu rekening aktif sebelum permintaan dibuat.</x-pesantren-ui::status>
    @elseif($organizations->isEmpty())<x-pesantren-ui::empty-state :title="$organizationSearch === '' ? 'Belum ada pesantren aktif' : 'Tidak ada pesantren aktif yang cocok'" :description="$organizationSearch === '' ? 'Pesantren dengan layanan aktif akan muncul untuk dipilih.' : 'Ubah kata kunci atau pastikan layanan pesantren sudah aktif.'" icon="mosque" />
    @else
        <form method="get" action="{{ route('platform.donations') }}" class="filter-form" role="search" aria-label="Cari pesantren untuk permintaan donasi">
            <div class="field"><label for="organization_search">Cari nama atau domain pesantren</label><input class="pu-input" id="organization_search" name="organization_search" maxlength="120" value="{{ $organizationSearch }}" placeholder="Contoh: pesantren atau domain.id"></div>
            <x-pesantren-ui::button type="submit" variant="secondary">Cari pesantren</x-pesantren-ui::button>
        </form>
        <p class="field-hint">Pilih pesantren dari hasil yang tampil. Hasil dibatasi 20 agar halaman tetap ringan.</p>
        <form method="post" action="{{ route('platform.donations.requests.store') }}" class="form-grid">@csrf
            <div class="field"><label for="organization_id">Pesantren</label><select class="pu-input" id="organization_id" name="organization_id" required><option value="">Pilih pesantren</option>@foreach($organizations as $organization)<option value="{{ $organization->id }}">{{ $organization->name }}</option>@endforeach</select></div>
            <div class="field"><label for="suggested_amount">Nominal anjuran (opsional)</label><input class="pu-input" id="suggested_amount" name="suggested_amount" type="number" min="1000" max="1000000000000" step="1000" placeholder="Kosongkan untuk nominal bebas"></div>
            <div class="field form-grid__wide"><label for="manual-message">Pesan untuk pesantren (opsional)</label><textarea class="pu-input" id="manual-message" name="message" rows="2" maxlength="500"></textarea></div>
            <div class="field form-grid__wide"><x-pesantren-ui::button type="submit">Buat permintaan sukarela</x-pesantren-ui::button></div>
        </form>
        <div class="pagination"><span>Menampilkan {{ $organizations->firstItem() }}–{{ $organizations->lastItem() }} dari {{ number_format($organizations->total(), 0, ',', '.') }} pesantren</span><div class="pagination-links">{{ $organizations->links() }}</div></div>
    @endif
</x-pesantren-ui::card>
@endif

<x-pesantren-ui::card aria-labelledby="donation-requests-title">
    <x-slot:header><div><h2 id="donation-requests-title">Riwayat permintaan</h2><p class="field-hint">Nominal diterima hanya dihitung setelah pemeriksaan manual.</p></div></x-slot:header>
    @if($requests->isEmpty())
        <x-pesantren-ui::empty-state title="Belum ada permintaan donasi" description="Permintaan manual dan berkala akan tercatat di sini." icon="receipt" />
    @else
        <x-pesantren-ui::data-table label="Permintaan donasi platform">
            <x-slot:desktop><table><caption class="pu-sr-only">Permintaan donasi, status, dan konfirmasi manual</caption><thead><tr><th>Kode</th><th>Pesantren</th><th>Sumber</th><th>Nominal</th><th>Status</th>@if($canManageDonations)<th>Verifikasi</th>@endif</tr></thead><tbody>
                @foreach($requests as $donationRequest)<tr><td><strong>{{ $donationRequest->request_code }}</strong><span class="field-hint">{{ $donationRequest->created_at?->format('d M Y') }}</span></td><td>{{ $donationRequest->organization?->name }}</td><td>{{ $donationRequest->source === 'recurring' ? 'Berkala' : 'Manual' }}</td><td>@if($donationRequest->confirmed_amount)Rp{{ number_format($donationRequest->confirmed_amount,0,',','.') }} terkonfirmasi @elseif($donationRequest->reported_amount)Rp{{ number_format($donationRequest->reported_amount,0,',','.') }} dilaporkan @elseif($donationRequest->suggested_amount)Anjuran Rp{{ number_format($donationRequest->suggested_amount,0,',','.') }} @else Bebas @endif</td><td><x-pesantren-ui::badge :tone="['confirmed'=>'success','reported'=>'warning','closed'=>'neutral'][$donationRequest->status] ?? 'info'">{{ ['pending'=>'Terbuka · sukarela','reported'=>'Menunggu verifikasi','confirmed'=>'Dikonfirmasi manual','closed'=>'Ditutup'][$donationRequest->status] ?? $donationRequest->status }}</x-pesantren-ui::badge></td>
                    @if($canManageDonations)<td>@if(in_array($donationRequest->status,['pending','reported'],true))@if((int) $donationRequest->requested_by === (int) auth('platform')->id())<span class="field-hint">Verifikasi harus dilakukan operator lain.</span>@else<form method="post" action="{{ route('platform.donations.requests.confirm', $donationRequest) }}" class="donation-verify-form">@csrf @method('PATCH')<label class="pu-sr-only" for="confirmed_amount_{{ $donationRequest->id }}">Nominal yang sudah dicek</label><input class="pu-input" id="confirmed_amount_{{ $donationRequest->id }}" name="confirmed_amount" type="number" min="1" max="1000000000000" step="1" required value="{{ old('confirmed_amount', $donationRequest->reported_amount) }}" placeholder="Rp setelah dicek"><x-pesantren-ui::button type="submit" variant="secondary" size="sm">Konfirmasi</x-pesantren-ui::button></form>@endif @else<span class="field-hint">{{ $donationRequest->confirmed_at?->format('d M Y') }}</span>@endif</td>@endif
                </tr>@endforeach
            </tbody></table></x-slot:desktop>
            <x-slot:mobile><ul class="pu-data-table__mobile-list">@foreach($requests as $donationRequest)<li class="pu-data-table__mobile-card donation-request-admin-card"><div class="donation-request-card__head"><div><strong>{{ $donationRequest->request_code }}</strong><span>{{ $donationRequest->organization?->name }} · {{ $donationRequest->created_at?->format('d M Y') }}</span></div><x-pesantren-ui::badge :tone="['confirmed'=>'success','reported'=>'warning','closed'=>'neutral'][$donationRequest->status] ?? 'info'">{{ ['pending'=>'Terbuka','reported'=>'Menunggu verifikasi','confirmed'=>'Dikonfirmasi manual','closed'=>'Ditutup'][$donationRequest->status] ?? $donationRequest->status }}</x-pesantren-ui::badge></div><p>{{ $donationRequest->source === 'recurring' ? 'Berkala' : 'Manual' }} · @if($donationRequest->confirmed_amount)Rp{{ number_format($donationRequest->confirmed_amount,0,',','.') }} terkonfirmasi @elseif($donationRequest->reported_amount)Rp{{ number_format($donationRequest->reported_amount,0,',','.') }} dilaporkan @elseif($donationRequest->suggested_amount)Anjuran Rp{{ number_format($donationRequest->suggested_amount,0,',','.') }}@else Nominal bebas @endif</p>@if($canManageDonations && in_array($donationRequest->status,['pending','reported'],true))@if((int) $donationRequest->requested_by === (int) auth('platform')->id())<span class="field-hint">Verifikasi harus dilakukan operator lain.</span>@else<form method="post" action="{{ route('platform.donations.requests.confirm', $donationRequest) }}" class="donation-verify-form">@csrf @method('PATCH')<label for="confirmed_amount_mobile_{{ $donationRequest->id }}">Nominal yang dicek di mutasi</label><input class="pu-input" id="confirmed_amount_mobile_{{ $donationRequest->id }}" name="confirmed_amount" type="number" min="1" max="1000000000000" required value="{{ old('confirmed_amount', $donationRequest->reported_amount) }}"><x-pesantren-ui::button type="submit" variant="secondary">Konfirmasi setelah cek</x-pesantren-ui::button></form>@endif @endif</li>@endforeach</ul></x-slot:mobile>
        </x-pesantren-ui::data-table>
        <div class="pagination"><span>Halaman {{ $requests->currentPage() }} dari {{ max(1, $requests->lastPage()) }}</span><div class="pagination-links">{{ $requests->links() }}</div></div>
    @endif
</x-pesantren-ui::card>
@endsection
