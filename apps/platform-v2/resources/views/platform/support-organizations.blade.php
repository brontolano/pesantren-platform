@extends('layouts.app')
@section('title', 'Akun pesantren')

@section('content')
<x-pesantren-ui::page-header title="Akun pesantren" description="Pilih satu pesantren untuk mencari akun admin yang perlu dibantu." />

<x-pesantren-ui::card aria-labelledby="support-organizations-title">
    <x-slot:header>
        <div class="dashboard-section-heading">
            <div><h2 id="support-organizations-title">Pesantren siap digunakan</h2><p class="field-hint">Pencarian hanya membuka akun pada pesantren yang dipilih.</p></div>
        </div>
    </x-slot:header>

    <form class="filters" method="get" action="{{ route('platform.support.organizations') }}">
        <div class="field"><label for="support-org-q">Cari pesantren</label><input class="pu-input" id="support-org-q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Nama atau domain"></div>
        <x-pesantren-ui::button type="submit" variant="secondary"><x-pesantren-ui::icon name="search" /> Cari pesantren</x-pesantren-ui::button>
    </form>

    @if($organizations->isEmpty())
        <x-pesantren-ui::empty-state title="Belum ada pesantren yang cocok" description="Pilih kata kunci lain atau tunggu hingga penyiapan pesantren selesai." icon="search" />
    @else
        <x-pesantren-ui::data-table label="Pesantren untuk pencarian akun support">
            <x-slot:desktop>
                <table>
                    <caption class="pu-sr-only">Pesantren yang dapat dipilih untuk pencarian akun admin</caption>
                    <thead><tr><th scope="col">Pesantren</th><th scope="col">Domain</th><th scope="col">Tindakan</th></tr></thead>
                    <tbody>
                        @foreach($organizations as $organization)
                            <tr><td><strong>{{ $organization->name }}</strong></td><td>{{ $organization->canonical_domain }}</td><td><a class="pu-button pu-button--secondary pu-button--sm" href="{{ route('platform.support.accounts', $organization) }}">Cari akun admin</a></td></tr>
                        @endforeach
                    </tbody>
                </table>
            </x-slot:desktop>
            <x-slot:mobile>
                <ul class="pu-data-table__mobile-list">
                    @foreach($organizations as $organization)
                        <li class="pu-data-table__mobile-card support-organization-card">
                            <strong>{{ $organization->name }}</strong><span>{{ $organization->canonical_domain }}</span>
                            <a class="pu-button pu-button--secondary" href="{{ route('platform.support.accounts', $organization) }}">Cari akun admin</a>
                        </li>
                    @endforeach
                </ul>
            </x-slot:mobile>
        </x-pesantren-ui::data-table>
        <div class="pagination"><span>Halaman {{ $organizations->currentPage() }} dari {{ max(1, $organizations->lastPage()) }}</span><div class="pagination-links">{{ $organizations->links() }}</div></div>
    @endif
</x-pesantren-ui::card>
@endsection
