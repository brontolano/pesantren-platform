@extends('layouts.app')
@section('title', 'Akun admin pesantren')

@section('content')
<x-pesantren-ui::page-header title="Akun admin pesantren" description="{{ $organization->name }} · {{ $organization->canonical_domain }}">
    <x-slot:actions><a class="pu-button pu-button--secondary" href="{{ route('platform.support.organizations') }}">Pilih pesantren lain</a></x-slot:actions>
</x-pesantren-ui::page-header>

<x-pesantren-ui::status title="Data dibatasi untuk akun admin pada pesantren ini." tone="info">Kata sandi, data santri, dan isi ruang kerja tidak dapat dilihat dari halaman support.</x-pesantren-ui::status>

<x-pesantren-ui::card aria-labelledby="support-accounts-title">
    <x-slot:header>
        <div class="dashboard-section-heading"><div><h2 id="support-accounts-title">Akun admin</h2><p class="field-hint">{{ number_format($accounts->total(), 0, ',', '.') }} akun ditemukan.</p></div></div>
    </x-slot:header>

    <form class="filters" method="get" action="{{ route('platform.support.accounts', $organization) }}">
        <div class="field"><label for="support-account-q">Cari nama atau email</label><input class="pu-input" id="support-account-q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Nama atau email"></div>
        <x-pesantren-ui::button type="submit" variant="secondary"><x-pesantren-ui::icon name="search" /> Cari akun</x-pesantren-ui::button>
    </form>

    @if($accounts->isEmpty())
        <x-pesantren-ui::empty-state title="Akun admin tidak ditemukan" description="Periksa ejaan nama atau email, lalu coba lagi." icon="users" />
    @else
        <x-pesantren-ui::data-table label="Akun admin pada pesantren terpilih">
            <x-slot:desktop>
                <table>
                    <caption class="pu-sr-only">Nama, email, dan status akun admin pada pesantren terpilih</caption>
                    <thead><tr><th scope="col">Nama</th><th scope="col">Email</th><th scope="col">Status</th><th scope="col">Tindakan</th></tr></thead>
                    <tbody>
                        @foreach($accounts as $account)
                            <tr>
                                <td><strong>{{ $account->name }}</strong></td><td>{{ $account->email }}</td>
                                <td><x-pesantren-ui::badge :tone="$account->is_active ? 'success' : 'neutral'">{{ $account->is_active ? 'Aktif' : 'Nonaktif' }}</x-pesantren-ui::badge></td>
                                <td><details class="support-access-confirm"><summary class="pu-button pu-button--secondary pu-button--sm">{{ $account->is_active ? 'Nonaktifkan akun' : 'Aktifkan akun' }}</summary><form method="post" action="{{ route('platform.support.accounts.update', [$organization, $account->id]) }}">@csrf @method('PATCH')<input type="hidden" name="is_active" value="{{ $account->is_active ? 0 : 1 }}"><p>Konfirmasi {{ $account->is_active ? 'menonaktifkan' : 'mengaktifkan' }} akun <strong>{{ $account->name }}</strong> di {{ $organization->name }}.</p><x-pesantren-ui::button type="submit" variant="danger" size="sm">Konfirmasi perubahan</x-pesantren-ui::button></form></details></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-slot:desktop>
            <x-slot:mobile>
                <ul class="pu-data-table__mobile-list">
                    @foreach($accounts as $account)
                        <li class="pu-data-table__mobile-card support-account-card">
                            <div><strong>{{ $account->name }}</strong><span>{{ $account->email }}</span></div>
                            <x-pesantren-ui::badge :tone="$account->is_active ? 'success' : 'neutral'">{{ $account->is_active ? 'Aktif' : 'Nonaktif' }}</x-pesantren-ui::badge>
                            <details class="support-access-confirm"><summary class="pu-button pu-button--secondary">{{ $account->is_active ? 'Nonaktifkan akun' : 'Aktifkan akun' }}</summary><form method="post" action="{{ route('platform.support.accounts.update', [$organization, $account->id]) }}">@csrf @method('PATCH')<input type="hidden" name="is_active" value="{{ $account->is_active ? 0 : 1 }}"><p>Konfirmasi perubahan akses untuk <strong>{{ $account->name }}</strong>?</p><x-pesantren-ui::button type="submit" variant="danger">Konfirmasi</x-pesantren-ui::button></form></details>
                        </li>
                    @endforeach
                </ul>
            </x-slot:mobile>
        </x-pesantren-ui::data-table>
        <div class="pagination"><span>Halaman {{ $accounts->currentPage() }} dari {{ max(1, $accounts->lastPage()) }}</span><div class="pagination-links">{{ $accounts->links() }}</div></div>
    @endif
</x-pesantren-ui::card>
@endsection
