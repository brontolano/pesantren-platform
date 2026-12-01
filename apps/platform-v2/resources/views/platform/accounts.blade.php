@extends('layouts.app')
@section('title', 'Akun')

@section('content')
<x-pesantren-ui::page-header title="Akun operator" description="Atur peran dan status akses anggota tim internal." />

@if($canManageOperators)
    @if($operatorInvitations->isNotEmpty())
    <x-pesantren-ui::card aria-labelledby="pending-operator-invitation-title">
        <x-slot:header><div><h2 id="pending-operator-invitation-title">Undangan yang menunggu</h2><p class="field-hint">Kirim undangan ulang dengan alamat email yang sama untuk membatalkan tautan sebelumnya.</p></div></x-slot:header>
        <ul class="operator-invitation-list">
            @foreach($operatorInvitations as $invitation)
                <li><span><strong>{{ $invitation->name }}</strong><small>{{ $invitation->email }} · {{ $invitation->role ? \App\Auth\PlatformRole::from($invitation->role)->label() : '' }}</small></span><x-pesantren-ui::badge tone="warning">Berlaku sampai {{ $invitation->expires_at?->format('d M, H:i') }}</x-pesantren-ui::badge></li>
            @endforeach
        </ul>
    </x-pesantren-ui::card>
    @endif
<x-pesantren-ui::card aria-labelledby="invite-operator-title">
    <x-slot:header><div><h2 id="invite-operator-title">Undang operator</h2><p class="field-hint">Undangan sekali pakai berlaku {{ number_format($operatorInvitationTtlMinutes, 0, ',', '.') }} menit. Kata sandi dibuat sendiri oleh penerima undangan.</p></div></x-slot:header>
    <form method="post" action="{{ route('platform.accounts.invite') }}" class="form-grid">@csrf
        <div class="field"><label for="operator-invite-name">Nama</label><input class="pu-input" id="operator-invite-name" name="name" required minlength="2" maxlength="120" autocomplete="name" value="{{ old('name') }}"></div>
        <div class="field"><label for="operator-invite-email">Email</label><input class="pu-input" id="operator-invite-email" name="email" type="email" required maxlength="190" autocomplete="email" value="{{ old('email') }}"></div>
        <div class="field"><label for="operator-invite-role">Peran dengan akses minimum</label><select class="pu-input" id="operator-invite-role" name="role" required>@foreach($roleOptions as $role => $label)<option value="{{ $role }}" @selected(old('role', 'support') === $role)>{{ $label }}</option>@endforeach</select></div>
        <div class="field form-grid__wide"><x-pesantren-ui::button type="submit">Kirim undangan</x-pesantren-ui::button></div>
    </form>
    <p class="field-hint">Undangan pemilik platform memberi wewenang penuh. Gunakan hanya untuk orang yang dipercaya mengelola seluruh sistem.</p>
</x-pesantren-ui::card>
@endif

<x-pesantren-ui::card aria-labelledby="accounts-title">
    <x-slot:header>
        <div class="dashboard-section-heading">
            <div><h2 id="accounts-title">Akun tim internal</h2><p class="field-hint">{{ number_format($accounts->total(), 0, ',', '.') }} akun operator. Pemilik terakhir tidak dapat dinonaktifkan.</p></div>
        </div>
    </x-slot:header>

    <x-pesantren-ui::data-table label="Akun superadmin">
        <x-slot:desktop>
            <table>
                <caption class="pu-sr-only">Akun operator pusat, peran, dan status keamanannya</caption>
                <thead><tr><th scope="col">Nama</th><th scope="col">Email</th><th scope="col">Peran</th><th scope="col">Status</th><th scope="col">Verifikasi dua langkah</th><th scope="col">Akses</th></tr></thead>
                <tbody>
                    @foreach($accounts as $account)
                        <tr>
                            <td><strong>{{ $account->name }}</strong></td>
                            <td class="operator-account-email">{{ $account->email }}</td>
                            <td><x-pesantren-ui::badge tone="neutral">{{ $account->platformRole()->label() }}</x-pesantren-ui::badge></td>
                            <td><x-pesantren-ui::badge :tone="$account->is_active ? 'success' : 'neutral'">{{ $account->is_active ? 'Aktif' : 'Nonaktif' }}</x-pesantren-ui::badge></td>
                            <td><x-pesantren-ui::badge :tone="$account->mfa_enabled ? 'success' : 'warning'">{{ $account->mfa_enabled ? 'Aktif' : 'Belum aktif' }}</x-pesantren-ui::badge></td>
                            <td>
                                @if(! $canManageOperators)
                                    <span class="field-hint">Akses dikelola pemilik platform</span>
                                @elseif($account->id === $currentOperatorId)
                                    <span class="field-hint">Akun Anda</span>
                                @elseif($account->role === 'owner' && $account->is_active && $activeOwnerCount < 2)
                                    <span class="field-hint">Pemilik aktif terakhir</span>
                                @else
                                    <form class="operator-access-form" method="post" action="{{ route('platform.accounts.access.update', $account) }}">
                                        @csrf @method('PATCH')
                                        <label class="pu-sr-only" for="operator-role-{{ $account->id }}">Peran {{ $account->name }}</label>
                                        <select class="pu-input" id="operator-role-{{ $account->id }}" name="role">
                                            @foreach($roleOptions as $role => $label)<option value="{{ $role }}" @selected($account->role === $role)>{{ $label }}</option>@endforeach
                                        </select>
                                        <input type="hidden" name="is_active" value="0">
                                        <label class="operator-access-form__status"><input type="checkbox" name="is_active" value="1" @checked($account->is_active)> Aktif</label>
                                        <x-pesantren-ui::button type="submit" variant="secondary" size="sm">Simpan akses</x-pesantren-ui::button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-slot:desktop>
        <x-slot:mobile>
            <ul class="pu-data-table__mobile-list">
                @foreach($accounts as $account)
                    <li class="pu-data-table__mobile-card dashboard-account-card">
                        <div class="dashboard-account-card__identity"><span class="pu-shell__avatar"><x-pesantren-ui::icon name="user" /></span><div><strong>{{ $account->name }}</strong><span>{{ $account->email }}</span></div></div>
                        <dl>
                            <dt>Peran</dt><dd>{{ $account->platformRole()->label() }}</dd>
                            <dt>Status</dt><dd><x-pesantren-ui::badge :tone="$account->is_active ? 'success' : 'neutral'">{{ $account->is_active ? 'Aktif' : 'Nonaktif' }}</x-pesantren-ui::badge></dd>
                            <dt>Verifikasi dua langkah</dt><dd><x-pesantren-ui::badge :tone="$account->mfa_enabled ? 'success' : 'warning'">{{ $account->mfa_enabled ? 'Aktif' : 'Belum aktif' }}</x-pesantren-ui::badge></dd>
                        </dl>
                        @if(! $canManageOperators)
                            <span class="field-hint">Akses dikelola pemilik platform</span>
                        @elseif($account->id === $currentOperatorId)
                            <span class="field-hint">Akun Anda</span>
                        @elseif(! ($account->role === 'owner' && $account->is_active && $activeOwnerCount < 2))
                            <form class="operator-access-form" method="post" action="{{ route('platform.accounts.access.update', $account) }}">
                                @csrf @method('PATCH')
                                <label for="operator-role-mobile-{{ $account->id }}">Peran</label>
                                <select class="pu-input" id="operator-role-mobile-{{ $account->id }}" name="role">
                                    @foreach($roleOptions as $role => $label)<option value="{{ $role }}" @selected($account->role === $role)>{{ $label }}</option>@endforeach
                                </select>
                                <input type="hidden" name="is_active" value="0">
                                <label class="operator-access-form__status"><input type="checkbox" name="is_active" value="1" @checked($account->is_active)> Aktif</label>
                                <x-pesantren-ui::button type="submit" variant="secondary">Simpan akses</x-pesantren-ui::button>
                            </form>
                        @else
                            <span class="field-hint">Pemilik aktif terakhir</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-slot:mobile>
    </x-pesantren-ui::data-table>

    <div class="pagination"><span>Halaman {{ $accounts->currentPage() }} dari {{ max(1, $accounts->lastPage()) }}</span><div class="pagination-links">{{ $accounts->links() }}</div></div>
</x-pesantren-ui::card>
@endsection
