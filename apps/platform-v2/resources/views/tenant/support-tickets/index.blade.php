@extends('layouts.app')
@section('title', 'Dukungan')
@section('panelType', 'tenant')
@section('content')
<x-pesantren-ui::page-header title="Dukungan" description="Sampaikan kendala layanan dan ikuti jawabannya di satu tempat. Tim belum menjanjikan waktu respons tertentu." />

<div class="support-ticket-grid">
    <x-pesantren-ui::card aria-labelledby="new-ticket-title">
        <x-slot:header><h2 id="new-ticket-title">Buat tiket bantuan</h2></x-slot:header>
        <form method="post" action="{{ route('tenant.support-tickets.store') }}" enctype="multipart/form-data" class="stack-form">
            @csrf
            <div class="field"><label for="category">Kategori</label><select class="pu-input" id="category" name="category" required><option value="">Pilih kategori</option><option value="akun">Akun dan akses</option><option value="domain" @selected(old('category', $domainRequest ? 'domain' : '') === 'domain')>Domain</option><option value="website">Website</option><option value="modul" @selected(old('category', $moduleRequest ? 'modul' : '') === 'modul')>Modul</option><option value="lainnya">Lainnya</option></select></div>
            <div class="field"><label for="subject">Ringkasan kendala atau permintaan</label><input class="pu-input" id="subject" name="subject" maxlength="160" value="{{ old('subject', $moduleRequest['subject'] ?? $domainRequest['subject'] ?? '') }}" required></div>
            <div class="field"><label for="impact">Dampak yang dirasakan</label><select class="pu-input" id="impact" name="impact" required><option value="rendah">Rendah — pekerjaan masih dapat dilanjutkan</option><option value="sedang">Sedang — sebagian pekerjaan terhambat</option><option value="tinggi">Tinggi — pekerjaan utama terhenti</option><option value="kritis">Kritis — layanan utama tidak dapat digunakan</option></select></div>
            <div class="field"><label for="body">Jelaskan kebutuhan atau kendala</label><textarea class="pu-input" id="body" name="body" rows="6" maxlength="5000" required>{{ old('body', $moduleRequest['body'] ?? $domainRequest['body'] ?? '') }}</textarea></div>
            <div class="field"><label for="attachments">Lampiran (opsional)</label><input class="pu-input" id="attachments" name="attachments[]" type="file" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" multiple><span class="field-hint">Maksimal 3 file, masing-masing 5 MB, format JPG, PNG, atau PDF. Jangan lampirkan data santri atau informasi rahasia.</span></div>
            <x-pesantren-ui::button type="submit"><x-pesantren-ui::icon name="plus" /> Kirim tiket</x-pesantren-ui::button>
        </form>
    </x-pesantren-ui::card>

    <x-pesantren-ui::card aria-labelledby="tickets-title">
        <x-slot:header><h2 id="tickets-title">Tiket organisasi</h2></x-slot:header>
        @if($tickets->isEmpty())
            <x-pesantren-ui::empty-state title="Belum ada tiket dukungan" description="Tiket yang Anda kirim akan muncul di sini beserta pembaruannya." icon="inbox" />
        @else
            <ul class="support-ticket-list">
                @foreach($tickets as $ticket)
                    <li><a href="{{ route('tenant.support-tickets.show', $ticket) }}"><span><strong>{{ $ticket->subject }}</strong><small>{{ $ticket->ticket_code }} · {{ $ticket->updated_at->format('d M Y H:i') }}</small></span><span class="support-ticket-status">{{ ['open'=>'Baru','in_progress'=>'Ditangani','waiting_on_platform'=>'Menunggu platform','waiting_on_tenant'=>'Menunggu pesantren','resolved'=>'Selesai','closed'=>'Ditutup'][$ticket->status] ?? 'Status tidak diketahui' }}</span></a></li>
                @endforeach
            </ul>
            <div class="pagination"><span>Halaman {{ $tickets->currentPage() }} dari {{ max(1, $tickets->lastPage()) }}</span><div class="pagination-links">{{ $tickets->links() }}</div></div>
        @endif
    </x-pesantren-ui::card>
</div>
@endsection
