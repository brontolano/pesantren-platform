@extends('layouts.app')
@section('title', $ticket->ticket_code)
@section('content')
<x-pesantren-ui::page-header title="{{ $ticket->subject }}" description="{{ $ticket->ticket_code }} · {{ $ticket->organization->name }} · Dampak {{ $ticket->impact }}">
    <x-slot:actions><a class="pu-button pu-button--secondary" href="{{ route('platform.support.tickets.index') }}">Kembali ke antrean</a></x-slot:actions>
</x-pesantren-ui::page-header>
<div class="support-ticket-grid support-ticket-grid--platform">
    <x-pesantren-ui::card aria-labelledby="ticket-conversation-title">
        <x-slot:header><h2 id="ticket-conversation-title">Percakapan dan catatan</h2></x-slot:header>
        <ol class="support-ticket-messages">
            @foreach($messages as $message)
                <li><div class="support-ticket-message {{ $message->is_internal ? 'support-ticket-message--internal' : '' }}"><strong>@if($message->is_internal)Catatan internal @elseif($message->actor_type === 'tenant_admin'){{ $ticket->organization->name }} @else Tim Pesantren.online @endif</strong><time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->format('d M Y H:i') }}</time><p>{{ $message->body }}</p>
                    @if($message->attachments->isNotEmpty())<ul>@foreach($message->attachments as $attachment)<li><a href="{{ route('platform.support.tickets.attachments.download', [$ticket, $attachment]) }}">Unduh {{ $attachment->original_name }} ({{ number_format($attachment->size_bytes / 1024, 0) }} KB)</a></li>@endforeach</ul>@endif
                </div></li>
            @endforeach
        </ol>
        @if($messages->hasPages())<div class="pagination"><span>Halaman percakapan {{ $messages->currentPage() }} dari {{ $messages->lastPage() }}</span><div class="pagination-links">{{ $messages->links() }}</div></div>@endif
        @if($ticket->status !== 'closed')
            <form method="post" action="{{ route('platform.support.tickets.reply', $ticket) }}" enctype="multipart/form-data" class="stack-form support-ticket-reply">@csrf
                <div class="field"><label for="body">Balasan atau catatan</label><textarea class="pu-input" id="body" name="body" rows="5" maxlength="5000" required></textarea></div>
                <label class="support-ticket-internal"><input type="checkbox" name="is_internal" value="1"> Simpan sebagai catatan internal (tidak terlihat oleh pesantren)</label>
                <div class="field"><label for="attachments">Lampiran (opsional)</label><input class="pu-input" id="attachments" name="attachments[]" type="file" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" multiple><span class="field-hint">Maksimal 3 file, masing-masing 5 MB. Hindari data santri.</span></div>
                <x-pesantren-ui::button type="submit">Simpan pesan</x-pesantren-ui::button>
            </form>
        @else<div class="notice notice-info" role="status">Tiket ditutup. Pesantren perlu mengirim tiket baru untuk kasus lanjutan.</div>@endif
    </x-pesantren-ui::card>

    <x-pesantren-ui::card aria-labelledby="ticket-settings-title">
        <x-slot:header><h2 id="ticket-settings-title">Tindak lanjut</h2></x-slot:header>
        <form method="post" action="{{ route('platform.support.tickets.update', $ticket) }}" class="stack-form">@csrf @method('PATCH')
            <div class="field"><label for="status">Status</label><select class="pu-input" id="status" name="status" required>@foreach(['open'=>'Baru','in_progress'=>'Ditangani','waiting_on_platform'=>'Menunggu platform','waiting_on_tenant'=>'Menunggu pesantren','resolved'=>'Selesai','closed'=>'Ditutup'] as $value=>$label)<option value="{{ $value }}" @selected($ticket->status === $value)>{{ $label }}</option>@endforeach</select></div>
            <div class="field"><label for="priority">Prioritas</label><select class="pu-input" id="priority" name="priority" required>@foreach(['urgent'=>'Mendesak','high'=>'Tinggi','normal'=>'Normal','low'=>'Rendah'] as $value=>$label)<option value="{{ $value }}" @selected($ticket->priority === $value)>{{ $label }}</option>@endforeach</select></div>
            <div class="field"><label for="assigned_operator_id">Penanggung jawab</label><select class="pu-input" id="assigned_operator_id" name="assigned_operator_id"><option value="">Belum ditugaskan</option>@foreach($operators as $operator)<option value="{{ $operator->id }}" @selected($ticket->assigned_operator_id === $operator->id)>{{ $operator->name }} · {{ $operator->platformRole()->label() }}</option>@endforeach</select></div>
            <x-pesantren-ui::button type="submit" variant="secondary">Simpan tindak lanjut</x-pesantren-ui::button>
        </form>
        <p class="field-hint support-ticket-privacy-note">Perubahan status dan penugasan masuk ke audit. Jangan menyalin data sensitif ke catatan dukungan.</p>
    </x-pesantren-ui::card>
</div>
@endsection
