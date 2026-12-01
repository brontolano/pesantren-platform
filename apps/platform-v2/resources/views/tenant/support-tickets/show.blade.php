@extends('layouts.app')
@section('title', $ticket->ticket_code)
@section('panelType', 'tenant')
@section('content')
<x-pesantren-ui::page-header title="{{ $ticket->subject }}" description="{{ $ticket->ticket_code }} · {{ ['open'=>'Baru','in_progress'=>'Ditangani','waiting_on_platform'=>'Menunggu platform','waiting_on_tenant'=>'Menunggu pesantren','resolved'=>'Selesai','closed'=>'Ditutup'][$ticket->status] ?? 'Status tidak diketahui' }}">
    <x-slot:actions><a class="pu-button pu-button--secondary" href="{{ route('tenant.support-tickets.index') }}">Kembali ke dukungan</a></x-slot:actions>
</x-pesantren-ui::page-header>

<x-pesantren-ui::card aria-label="Percakapan tiket">
    <ol class="support-ticket-messages">
        @foreach($messages as $message)
            <li><div class="support-ticket-message"><strong>{{ $message->actor_type === 'tenant_admin' ? 'Pesantren' : 'Tim Pesantren.online' }}</strong><time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->format('d M Y H:i') }}</time><p>{{ $message->body }}</p>
                @if($message->attachments->isNotEmpty())<ul>@foreach($message->attachments as $attachment)<li><a href="{{ route('tenant.support-tickets.attachments.download', [$ticket, $attachment]) }}">Unduh {{ $attachment->original_name }}</a></li>@endforeach</ul>@endif
            </div></li>
        @endforeach
    </ol>
    @if($messages->hasPages())<div class="pagination"><span>Halaman percakapan {{ $messages->currentPage() }} dari {{ $messages->lastPage() }}</span><div class="pagination-links">{{ $messages->links() }}</div></div>@endif
    @if($ticket->status !== 'closed')
        <form method="post" action="{{ route('tenant.support-tickets.reply', $ticket) }}" enctype="multipart/form-data" class="stack-form support-ticket-reply">@csrf
            <div class="field"><label for="body">Balasan</label><textarea class="pu-input" id="body" name="body" rows="5" maxlength="5000" required></textarea></div>
            <div class="field"><label for="attachments">Lampiran (opsional)</label><input class="pu-input" id="attachments" name="attachments[]" type="file" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" multiple><span class="field-hint">Maksimal 3 file, masing-masing 5 MB. Jangan lampirkan data santri atau informasi rahasia.</span></div>
            <x-pesantren-ui::button type="submit">Kirim balasan</x-pesantren-ui::button>
        </form>
    @else
        <div class="notice notice-info" role="status">Tiket ini sudah ditutup. Buat tiket baru jika masih memerlukan bantuan.</div>
    @endif
</x-pesantren-ui::card>
@endsection
