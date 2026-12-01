@extends('layouts.app')
@section('title', 'Tagihan donasi platform')
@section('content')
<x-pesantren-ui::page-header title="Tagihan donasi platform" description="Dukungan Anda membantu menjaga keberlanjutan layanan Pesantren.online." />
<x-pesantren-ui::status title="Donasi bersifat sukarela" tone="info">Permintaan ini bukan kewajiban pembayaran dan tidak memengaruhi status maupun akses layanan pesantren.</x-pesantren-ui::status>

<x-pesantren-ui::card aria-labelledby="donation-requests-title">
    <x-slot:header><div><h2 id="donation-requests-title">Permintaan donasi</h2><p class="field-hint">Nominal yang disarankan dapat diabaikan. Anda tetap bebas menentukan dukungan.</p></div></x-slot:header>
    @forelse($requests as $donationRequest)
        <article class="donation-request-card">
            <div class="donation-request-card__head"><div><strong>{{ $donationRequest->request_code }}</strong><span>{{ $donationRequest->source === 'recurring' ? 'Permintaan berkala' : 'Permintaan dari operator' }} · {{ $donationRequest->created_at?->format('d M Y') }}</span></div><x-pesantren-ui::badge :tone="['confirmed'=>'success','reported'=>'warning','closed'=>'neutral'][$donationRequest->status] ?? 'info'">{{ ['pending'=>'Terbuka · sukarela','reported'=>'Menunggu verifikasi','confirmed'=>'Donasi dikonfirmasi','closed'=>'Ditutup'][$donationRequest->status] ?? $donationRequest->status }}</x-pesantren-ui::badge></div>
            @if($donationRequest->suggested_amount)<p>Usulan dukungan: <strong>Rp{{ number_format($donationRequest->suggested_amount, 0, ',', '.') }}</strong></p>@else<p>Nominal dukungan: <strong>Bebas</strong></p>@endif
            @if($donationRequest->message)<p>{{ $donationRequest->message }}</p>@endif
            @if($donationRequest->status === 'pending')
                <form class="donation-report-form" method="post" action="{{ route('tenant.donations.report', $donationRequest) }}">@csrf
                    <div class="field"><label for="reported_amount_{{ $donationRequest->id }}">Jumlah yang ditransfer</label><input class="pu-input" id="reported_amount_{{ $donationRequest->id }}" name="reported_amount" type="number" min="1" max="1000000000000" inputmode="numeric" required placeholder="Contoh: 100000"></div>
                    <x-pesantren-ui::button type="submit" variant="secondary">Saya sudah transfer</x-pesantren-ui::button>
                </form>
            @elseif($donationRequest->status === 'reported')
                <p class="field-hint">Dilaporkan: Rp{{ number_format($donationRequest->reported_amount, 0, ',', '.') }}. Operator akan memeriksa mutasi rekening secara manual.</p>
            @elseif($donationRequest->status === 'confirmed')
                <p class="field-hint">Dikonfirmasi: Rp{{ number_format($donationRequest->confirmed_amount, 0, ',', '.') }} pada {{ $donationRequest->confirmed_at?->format('d M Y') }}.</p>
            @endif
        </article>
    @empty
        <x-pesantren-ui::empty-state title="Belum ada permintaan donasi" description="Dukungan tetap dapat diberikan melalui rekening berikut tanpa menunggu permintaan." icon="heart" />
    @endforelse
    @if($requests->hasPages())<div class="pagination"><span>Halaman {{ $requests->currentPage() }} dari {{ max(1, $requests->lastPage()) }}</span><div class="pagination-links">{{ $requests->links() }}</div></div>@endif
</x-pesantren-ui::card>

<x-pesantren-ui::card aria-labelledby="donation-bank-title">
    <x-slot:header><div><h2 id="donation-bank-title">Rekening donasi platform</h2><p class="field-hint">Pastikan nama penerima dan nomor rekening sesuai sebelum transfer.</p></div></x-slot:header>
    @if($bankAccounts->isEmpty())
        <x-pesantren-ui::empty-state title="Informasi rekening belum tersedia" description="Silakan hubungi tim Pesantren.online untuk informasi rekening donasi." icon="receipt" />
    @else
        <div class="donation-bank-list">
            @foreach($bankAccounts as $account)
                <article class="donation-bank-card">
                    <div class="donation-bank-card__brand">@if($account->logo_path)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($account->logo_path) }}" alt="Logo {{ $account->bank_name }}" loading="lazy">@else<span aria-hidden="true">{{ mb_substr($account->bank_name, 0, 2) }}</span>@endif<h3>{{ $account->bank_name }}</h3></div>
                    <dl><dt>Nomor rekening</dt><dd><strong>{{ $account->account_number }}</strong></dd><dt>Atas nama</dt><dd>{{ $account->account_name }}</dd></dl>
                    @if($account->instructions)<p>{{ $account->instructions }}</p>@endif
                </article>
            @endforeach
        </div>
    @endif
    <p class="field-hint">Setelah transfer, laporkan jumlah pada permintaan yang sesuai. Konfirmasi dilakukan manual setelah mutasi rekening diperiksa.</p>
</x-pesantren-ui::card>
@endsection
